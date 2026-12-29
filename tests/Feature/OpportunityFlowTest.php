<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OpportunityFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createOpportunity(array $overrides = []): Opportunity
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => $overrides['company_name'] ?? 'Placement Tech',
            'slug' => 'placement-tech-'.uniqid(),
            'location' => $overrides['location'] ?? 'Lahore',
            'is_verified' => true,
        ]);

        unset($overrides['company_name']);

        return Opportunity::query()->create(array_merge([
            'company_id' => $company->id,
            'title' => 'Junior Laravel Developer',
            'slug' => 'junior-laravel-developer-'.uniqid(),
            'description' => 'Build clean Laravel and Vue 3 applications.',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'location' => 'Lahore',
            'salary_min' => 80000,
            'salary_max' => 150000,
            'status' => OpportunityStatus::Published->value,
            'deadline_at' => now()->addDays(10)->toDateString(),
        ], $overrides));
    }

    public function test_listing_page_filters_active_opportunities(): void
    {
        $this->createOpportunity([
            'title' => 'Remote Vue Engineer',
            'work_mode' => 'remote',
            'location' => 'Karachi',
            'type' => 'full_time',
        ]);

        $this->createOpportunity([
            'title' => 'Onsite PHP Intern',
            'work_mode' => 'onsite',
            'location' => 'Lahore',
            'type' => 'internship',
        ]);

        $this->createOpportunity([
            'title' => 'Expired Role',
            'work_mode' => 'remote',
            'deadline_at' => now()->subDay()->toDateString(),
        ]);

        $this->get(route('opportunities.index', [
            'search' => 'Vue',
            'work_mode' => 'remote',
            'city' => 'Karachi',
            'type' => 'full_time',
        ]))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('opportunities/Index')
                    ->has('opportunities.data', 1)
                    ->where('opportunities.data.0.title', 'Remote Vue Engineer')
                    ->where('filters.search', 'Vue')
                    ->where('filters.work_mode', 'remote')
                    ->where('filters.city', 'Karachi')
                    ->where('filters.type', 'full_time')
            );
    }

    public function test_show_page_displays_conditional_application_states(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);
        $skill = Skill::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $opportunity = $this->createOpportunity();
        $opportunity->skills()->attach($skill->id, ['is_required' => true]);

        $this->actingAs($candidate)
            ->get(route('opportunities.show', $opportunity))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('opportunities/Show')
                    ->where('opportunity.id', $opportunity->id)
                    ->where('applicationState.canApply', true)
                    ->where('applicationState.hasApplied', false)
                    ->where('applicationState.isClosed', false)
            );

        Application::query()->create([
            'opportunity_id' => $opportunity->id,
            'candidate_id' => $candidate->id,
            'status' => ApplicationStatus::Applied,
            'cover_note' => 'Already applied to this role.',
        ]);

        $this->actingAs($candidate)
            ->get(route('opportunities.show', $opportunity))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('opportunities/Show')
                    ->where('applicationState.canApply', false)
                    ->where('applicationState.hasApplied', true)
                    ->where('applicationState.appliedStatus', 'applied')
            );
    }

    public function test_candidate_can_apply_with_pdf_resume(): void
    {
        Storage::fake('public');

        $candidate = User::factory()->create(['role' => 'candidate']);
        $opportunity = $this->createOpportunity();
        $resume = UploadedFile::fake()->create('my-cv.pdf', 120, 'application/pdf');

        $response = $this->actingAs($candidate)
            ->post(route('opportunities.apply', $opportunity), [
                'cover_letter' => 'I have strong experience in Laravel, Vue 3, and Inertia.js.',
                'resume' => $resume,
            ]);

        $response->assertRedirect(route('opportunities.show', $opportunity));
        $response->assertSessionHas('success');

        $application = Application::query()
            ->where('opportunity_id', $opportunity->id)
            ->where('candidate_id', $candidate->id)
            ->first();

        $this->assertNotNull($application);
        $this->assertSame(ApplicationStatus::Applied, $application->status);
        $this->assertNotNull($application->resume_snapshot_url);
        $this->assertTrue(Storage::disk('public')->exists('resumes/'.$resume->hashName()));
    }

    public function test_duplicate_and_expired_applications_are_blocked(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);
        $active = $this->createOpportunity();
        $expired = $this->createOpportunity([
            'deadline_at' => now()->subDays(2)->toDateString(),
        ]);

        Application::query()->create([
            'opportunity_id' => $active->id,
            'candidate_id' => $candidate->id,
            'status' => ApplicationStatus::Applied,
            'cover_note' => 'Initial application note.',
        ]);

        $this->actingAs($candidate)
            ->post(route('opportunities.apply', $active), [
                'cover_letter' => 'Trying to submit a duplicate application here.',
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, Application::query()->where('opportunity_id', $active->id)->count());

        $this->actingAs($candidate)
            ->post(route('opportunities.apply', $expired), [
                'cover_letter' => 'Trying to apply after deadline has passed.',
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Application::query()->where('opportunity_id', $expired->id)->count());
    }

    public function test_apply_validates_cover_letter_and_resume_file_type(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);
        $opportunity = $this->createOpportunity();
        $invalidFile = UploadedFile::fake()->create('notes.txt', 20, 'text/plain');

        $this->actingAs($candidate)
            ->post(route('opportunities.apply', $opportunity), [
                'cover_letter' => 'Too short',
                'resume' => $invalidFile,
            ])
            ->assertSessionHasErrors(['cover_letter', 'resume']);
    }

    public function test_employer_cannot_apply_to_opportunity(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $opportunity = $this->createOpportunity();

        $this->actingAs($employer)
            ->post(route('opportunities.apply', $opportunity), [
                'cover_letter' => 'Employer trying to submit an application.',
            ])
            ->assertForbidden();
    }
}

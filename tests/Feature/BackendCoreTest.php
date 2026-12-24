<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_rejects_admin_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Attacker User',
            'email' => 'attacker@placement.local',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'admin',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'attacker@placement.local']);
    }

    public function test_public_registration_allows_employer_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'New Employer',
            'email' => 'new-employer@placement.local',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'employer',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'new-employer@placement.local',
            'role' => 'employer',
        ]);
    }

    public function test_candidate_can_upsert_profile_with_skills_and_employer_is_forbidden(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);
        $employer = User::factory()->create(['role' => 'employer']);
        $skill = Skill::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);

        $this->actingAs($employer)
            ->putJson(route('candidate.profile.upsert'), ['headline' => 'Blocked'])
            ->assertForbidden();

        $response = $this->actingAs($candidate)
            ->putJson(route('candidate.profile.upsert'), [
                'headline' => 'Full-Stack Laravel Developer',
                'bio' => 'Building clean APIs.',
                'education' => [['degree' => 'BSCS', 'institution' => 'Demo Uni', 'year' => 2025]],
                'experience' => [['title' => 'Intern', 'company' => 'Demo Co', 'years' => 1]],
                'experience_years' => 1,
                'location' => 'Lahore',
                'is_open_to_work' => true,
                'skills' => [
                    ['skill_id' => $skill->id, 'proficiency' => 'advanced'],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('profile.headline', 'Full-Stack Laravel Developer');

        $this->assertDatabaseHas('candidate_profiles', [
            'user_id' => $candidate->id,
            'headline' => 'Full-Stack Laravel Developer',
        ]);
    }

    public function test_employer_a_cannot_update_or_delete_employer_b_opportunity(): void
    {
        $employerA = User::factory()->create(['role' => 'employer']);
        $employerB = User::factory()->create(['role' => 'employer']);

        $companyB = Company::query()->create([
            'owner_id' => $employerB->id,
            'name' => 'Company B',
            'slug' => 'company-b',
            'is_verified' => true,
        ]);

        $opportunityB = Opportunity::query()->create([
            'company_id' => $companyB->id,
            'title' => 'Backend Engineer',
            'slug' => 'backend-engineer',
            'description' => 'Work on Laravel backend.',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'status' => 'published',
        ]);

        $this->actingAs($employerA)
            ->putJson(route('opportunities.update', $opportunityB), [
                'title' => 'Hacked Title',
            ])
            ->assertForbidden();

        $this->actingAs($employerA)
            ->deleteJson(route('opportunities.destroy', $opportunityB))
            ->assertForbidden();

        $this->actingAs($employerA)
            ->postJson(route('opportunities.store'), [
                'company_id' => $companyB->id,
                'title' => 'Spoofed Job',
                'description' => 'Trying to post under Company B.',
                'type' => 'full_time',
                'work_mode' => 'remote',
            ])
            ->assertForbidden();
    }

    public function test_opportunity_scopes_filter_active_and_company(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $companyOne = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Alpha Tech',
            'slug' => 'alpha-tech',
        ]);
        $companyTwo = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Beta Tech',
            'slug' => 'beta-tech',
        ]);

        Opportunity::query()->create([
            'company_id' => $companyOne->id,
            'title' => 'Active Role',
            'slug' => 'active-role',
            'description' => 'Published role.',
            'type' => 'full_time',
            'work_mode' => 'onsite',
            'status' => 'published',
        ]);

        Opportunity::query()->create([
            'company_id' => $companyTwo->id,
            'title' => 'Draft Role',
            'slug' => 'draft-role',
            'description' => 'Draft role.',
            'type' => 'full_time',
            'work_mode' => 'onsite',
            'status' => 'draft',
        ]);

        $this->assertSame(1, Opportunity::query()->active()->count());
        $this->assertSame(1, Opportunity::query()->forCompany($companyOne)->count());
    }
}

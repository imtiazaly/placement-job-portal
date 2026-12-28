<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_shared_auth_user_only_exposes_minimal_fields_and_flash_messages(): void
    {
        $user = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($user)
            ->withSession(['success' => 'Welcome back!'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Dashboard')
                    ->where('auth.user.id', $user->id)
                    ->where('auth.user.name', $user->name)
                    ->where('auth.user.email', $user->email)
                    ->where('auth.user.role', 'candidate')
                    ->missing('auth.user.password')
                    ->missing('auth.user.two_factor_secret')
                    ->missing('auth.user.remember_token')
                    ->missing('auth.user.created_at')
                    ->where('flash.success', 'Welcome back!')
            );
    }

    public function test_candidate_dashboard_returns_real_profile_and_application_stats(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);
        $employer = User::factory()->create(['role' => 'employer']);

        $profile = CandidateProfile::query()->create([
            'user_id' => $candidate->id,
            'headline' => 'Junior Laravel Developer',
            'bio' => 'Building APIs and Vue interfaces.',
            'location' => 'Lahore',
        ]);
        $skill = Skill::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $profile->skills()->attach($skill->id, ['proficiency' => 'intermediate']);

        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Acme Labs',
            'slug' => 'acme-labs',
            'is_verified' => true,
        ]);

        $publishedJob = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'Backend Engineer',
            'slug' => 'backend-engineer',
            'description' => 'Work on Laravel APIs.',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'status' => OpportunityStatus::Published->value,
        ]);

        $shortlistedJob = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'Full Stack Intern',
            'slug' => 'full-stack-intern',
            'description' => 'Work on Laravel + Vue.',
            'type' => 'internship',
            'work_mode' => 'hybrid',
            'status' => OpportunityStatus::Published->value,
        ]);

        Application::query()->create([
            'opportunity_id' => $publishedJob->id,
            'candidate_id' => $candidate->id,
            'status' => ApplicationStatus::Applied->value,
        ]);

        $shortlistedApplication = Application::query()->create([
            'opportunity_id' => $shortlistedJob->id,
            'candidate_id' => $candidate->id,
            'status' => ApplicationStatus::Shortlisted->value,
        ]);

        ApplicationStatusHistory::query()->create([
            'application_id' => $shortlistedApplication->id,
            'from_status' => ApplicationStatus::Applied->value,
            'to_status' => ApplicationStatus::Shortlisted->value,
            'changed_by' => $employer->id,
            'note' => 'Strong Laravel portfolio.',
            'created_at' => now(),
        ]);

        $this->actingAs($candidate)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Dashboard')
                    ->where('role', 'candidate')
                    ->where('candidateStats.profileCompleteness.completed', 4)
                    ->where('candidateStats.profileCompleteness.total', 7)
                    ->where('candidateStats.profileCompleteness.percentage', 57)
                    ->where('candidateStats.totalApplications', 2)
                    ->where('candidateStats.activeApplications', 2)
                    ->where('candidateStats.statusCounts.applied', 1)
                    ->where('candidateStats.statusCounts.shortlisted', 1)
                    ->where('candidateStats.activeOpportunitiesCount', 2)
                    ->has('candidateStats.recentTimeline', 1)
                    ->where('candidateStats.recentTimeline.0.opportunity_title', 'Full Stack Intern')
                    ->where('candidateStats.recentTimeline.0.to_status', 'shortlisted')
            );
    }

    public function test_employer_dashboard_is_scoped_to_owned_companies_and_returns_real_funnel(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $otherEmployer = User::factory()->create(['role' => 'employer']);
        $candidateOne = User::factory()->create(['role' => 'candidate']);
        $candidateTwo = User::factory()->create(['role' => 'candidate']);

        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Northstar Tech',
            'slug' => 'northstar-tech',
            'is_verified' => true,
        ]);

        $otherCompany = Company::query()->create([
            'owner_id' => $otherEmployer->id,
            'name' => 'Other Corp',
            'slug' => 'other-corp',
            'is_verified' => true,
        ]);

        $publishedJob = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'Vue Frontend Developer',
            'slug' => 'vue-frontend-developer',
            'description' => 'Build Inertia dashboards.',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'status' => OpportunityStatus::Published->value,
        ]);

        Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'QA Engineer',
            'slug' => 'qa-engineer',
            'description' => 'Draft listing.',
            'type' => 'contract',
            'work_mode' => 'onsite',
            'status' => OpportunityStatus::Draft->value,
        ]);

        // Unrelated employer opportunity that must NOT appear in counts.
        $otherJob = Opportunity::query()->create([
            'company_id' => $otherCompany->id,
            'title' => 'External Role',
            'slug' => 'external-role',
            'description' => 'Should be excluded.',
            'type' => 'full_time',
            'work_mode' => 'onsite',
            'status' => OpportunityStatus::Published->value,
        ]);

        Application::query()->create([
            'opportunity_id' => $publishedJob->id,
            'candidate_id' => $candidateOne->id,
            'status' => ApplicationStatus::Shortlisted->value,
        ]);

        Application::query()->create([
            'opportunity_id' => $publishedJob->id,
            'candidate_id' => $candidateTwo->id,
            'status' => ApplicationStatus::Offered->value,
        ]);

        Application::query()->create([
            'opportunity_id' => $otherJob->id,
            'candidate_id' => $candidateOne->id,
            'status' => ApplicationStatus::Applied->value,
        ]);

        $this->actingAs($employer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Dashboard')
                    ->where('role', 'employer')
                    ->where('employerStats.companiesCount', 1)
                    ->where('employerStats.jobs.total', 2)
                    ->where('employerStats.jobs.published', 1)
                    ->where('employerStats.jobs.pending', 1)
                    ->where('employerStats.applicants.total', 2)
                    ->where('employerStats.applicants.shortlisted', 1)
                    ->where('employerStats.applicants.offered', 1)
                    ->where('employerStats.applicants.applied', 0)
                    ->has('employerStats.recentOpportunities', 2)
            );
    }
}

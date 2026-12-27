<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_logout_with_sanctum_token(): void
    {
        $user = User::factory()->create([
            'email' => 'candidate@example.com',
            'password' => 'password123',
            'role' => 'candidate',
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'candidate@example.com',
            'password' => 'password123',
            'device_name' => 'phpunit',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'name', 'email', 'role', 'created_at'],
                ],
            ])
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token')
            ->assertJsonMissingPath('data.user.two_factor_secret');

        $token = (string) $loginResponse->json('data.token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invalid_login_returns_401_and_missing_fields_return_422(): void
    {
        User::factory()->create([
            'email' => 'candidate@example.com',
            'password' => 'correct-password',
            'role' => 'candidate',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'candidate@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->create([
            'email' => 'candidate@example.com',
            'password' => 'correct-password',
            'role' => 'candidate',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'candidate@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'candidate@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_protected_routes_require_sanctum_token(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertStatus(401);
        $this->getJson('/api/v1/candidate/profile')->assertStatus(401);
        $this->getJson('/api/v1/applications')->assertStatus(401);
    }

    public function test_public_opportunities_index_is_paginated_and_show_handles_404(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Acme Labs',
            'slug' => 'acme-labs',
            'is_verified' => true,
        ]);

        $opportunity = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'Junior Laravel Developer',
            'slug' => 'junior-laravel-developer',
            'description' => 'Build REST APIs.',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'status' => OpportunityStatus::Published,
        ]);

        $this->getJson('/api/v1/opportunities')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['id', 'company_id', 'title', 'slug', 'type', 'work_mode', 'status'],
                ],
                'links',
                'meta' => ['current_page', 'per_page', 'total'],
            ]);

        $this->getJson("/api/v1/opportunities/{$opportunity->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $opportunity->id);

        $this->getJson('/api/v1/opportunities/999999')
            ->assertStatus(404);
    }

    public function test_public_opportunities_support_query_filters(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Filter Corp',
            'slug' => 'filter-corp',
        ]);

        $matching = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'Laravel Backend Intern',
            'slug' => 'laravel-backend-intern',
            'description' => 'Build REST APIs in Karachi.',
            'type' => 'internship',
            'work_mode' => 'remote',
            'location' => 'Karachi',
            'status' => OpportunityStatus::Published,
        ]);

        Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'React Frontend Engineer',
            'slug' => 'react-frontend-engineer',
            'description' => 'Build UI components in Lahore.',
            'type' => 'full_time',
            'work_mode' => 'onsite',
            'location' => 'Lahore',
            'status' => OpportunityStatus::Published,
        ]);

        // Draft matching same search must NOT leak
        Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'Draft Laravel Intern',
            'slug' => 'draft-laravel-intern',
            'description' => 'Internal draft.',
            'type' => 'internship',
            'work_mode' => 'remote',
            'location' => 'Karachi',
            'status' => OpportunityStatus::Draft,
        ]);

        $this->getJson('/api/v1/opportunities?search=Laravel&city=Karachi&type=internship&work_mode=remote')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_employer_can_crud_opportunity_and_candidate_gets_403(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $candidate = User::factory()->create(['role' => 'candidate']);
        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Beta Corp',
            'slug' => 'beta-corp',
        ]);

        $employerToken = $employer->createToken('test')->plainTextToken;
        $candidateToken = $candidate->createToken('test')->plainTextToken;

        $payload = [
            'company_id' => $company->id,
            'title' => 'Backend Engineer',
            'description' => 'Work on Laravel APIs.',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'status' => 'published',
        ];

        $this->withHeader('Authorization', "Bearer {$candidateToken}")
            ->postJson('/api/v1/opportunities', $payload)
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();

        $createResponse = $this->withHeader('Authorization', "Bearer {$employerToken}")
            ->postJson('/api/v1/opportunities', $payload)
            ->assertStatus(201)
            ->assertJsonPath('data.title', 'Backend Engineer');

        $opportunityId = (int) $createResponse->json('data.id');

        $this->withHeader('Authorization', "Bearer {$employerToken}")
            ->putJson("/api/v1/opportunities/{$opportunityId}", [
                'title' => 'Senior Backend Engineer',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Senior Backend Engineer');

        $this->withHeader('Authorization', "Bearer {$employerToken}")
            ->deleteJson("/api/v1/opportunities/{$opportunityId}")
            ->assertStatus(204);
    }

    public function test_candidate_profile_and_application_flow_with_409_duplicate_conflict(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $candidate = User::factory()->create(['role' => 'candidate']);
        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Gamma Tech',
            'slug' => 'gamma-tech',
        ]);
        $opportunity = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'Full-Stack Intern',
            'slug' => 'full-stack-intern',
            'description' => 'Laravel and Vue internship.',
            'type' => 'internship',
            'work_mode' => 'hybrid',
            'status' => OpportunityStatus::Published,
        ]);

        $token = $candidate->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/candidate/profile')
            ->assertStatus(404);

        // First PUT creates the profile (201 Created)
        $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/v1/candidate/profile', [
                'headline' => 'Full-Stack Developer',
                'experience_years' => 1,
                'location' => 'Karachi',
                'is_open_to_work' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.headline', 'Full-Stack Developer');

        // Second PUT updates the profile (200 OK)
        $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/v1/candidate/profile', [
                'headline' => 'Senior Full-Stack Developer',
            ])
            ->assertOk()
            ->assertJsonPath('data.headline', 'Senior Full-Stack Developer');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/opportunities/{$opportunity->id}/apply", [
                'cover_note' => 'Excited to apply!',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'applied');

        // Duplicate apply returns 409 Conflict
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/opportunities/{$opportunity->id}/apply", [
                'cover_note' => 'Applying again',
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'You have already applied to this opportunity.');

        // Candidate sees own application list
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/applications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    ['id', 'opportunity_id', 'candidate_id', 'status', 'cover_note'],
                ],
                'links',
                'meta',
            ]);
    }

    public function test_owning_employer_can_update_application_status_and_records_history(): void
    {
        $owner = User::factory()->create(['role' => 'employer']);
        $otherEmployer = User::factory()->create(['role' => 'employer']);
        $candidate = User::factory()->create(['role' => 'candidate']);

        $company = Company::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Delta Systems',
            'slug' => 'delta-systems',
        ]);
        $opportunity = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'QA Automation Intern',
            'slug' => 'qa-automation-intern',
            'description' => 'Write API and E2E tests.',
            'type' => 'internship',
            'work_mode' => 'remote',
            'status' => OpportunityStatus::Published,
        ]);
        $application = Application::query()->create([
            'opportunity_id' => $opportunity->id,
            'candidate_id' => $candidate->id,
            'status' => ApplicationStatus::Applied,
        ]);

        $ownerToken = $owner->createToken('test')->plainTextToken;
        $otherEmployerToken = $otherEmployer->createToken('test')->plainTextToken;
        $candidateToken = $candidate->createToken('test')->plainTextToken;

        // Candidate gets 403
        $this->withHeader('Authorization', "Bearer {$candidateToken}")
            ->patchJson("/api/v1/applications/{$application->id}/status", [
                'status' => 'shortlisted',
            ])
            ->assertStatus(403);

        // Non-owning employer gets 403
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$otherEmployerToken}")
            ->patchJson("/api/v1/applications/{$application->id}/status", [
                'status' => 'shortlisted',
            ])
            ->assertStatus(403);

        // Invalid status gets 422
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$ownerToken}")
            ->patchJson("/api/v1/applications/{$application->id}/status", [
                'status' => 'hired_invalid',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        // Owning employer updates status -> 200 OK + history log
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$ownerToken}")
            ->patchJson("/api/v1/applications/{$application->id}/status", [
                'status' => 'shortlisted',
                'note' => 'Strong portfolio and API skills.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'shortlisted');

        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'from_status' => 'applied',
            'to_status' => 'shortlisted',
            'changed_by' => $owner->id,
            'note' => 'Strong portfolio and API skills.',
        ]);
    }
}

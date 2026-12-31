<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use App\Notifications\ApplicationStatusChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\TestCase;

class SearchQueuesSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_can_filter_only_opted_in_candidates_by_all_facets(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $laravel = Skill::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $react = Skill::query()->create(['name' => 'React', 'slug' => 'react']);

        $matchUser = User::factory()->create(['name' => 'Ali Khan', 'role' => 'candidate']);
        $matchProfile = CandidateProfile::query()->create([
            'user_id' => $matchUser->id,
            'headline' => 'Senior Laravel Backend Engineer',
            'bio' => 'Building scalable APIs',
            'location' => 'Lahore',
            'experience_years' => 4,
            'is_open_to_work' => true,
        ]);
        $matchProfile->skills()->attach($laravel->id, ['proficiency' => 'advanced']);

        // Private candidate matching all filters — MUST NOT appear
        $privateUser = User::factory()->create(['name' => 'Private Dev', 'role' => 'candidate']);
        $privateProfile = CandidateProfile::query()->create([
            'user_id' => $privateUser->id,
            'headline' => 'Senior Laravel Backend Engineer',
            'location' => 'Lahore',
            'experience_years' => 5,
            'is_open_to_work' => false,
        ]);
        $privateProfile->skills()->attach($laravel->id, ['proficiency' => 'advanced']);

        // Public candidate with wrong skill/city/exp — MUST NOT appear
        $otherUser = User::factory()->create(['name' => 'Sara Dev', 'role' => 'candidate']);
        $otherProfile = CandidateProfile::query()->create([
            'user_id' => $otherUser->id,
            'headline' => 'Junior Frontend Developer',
            'location' => 'Karachi',
            'experience_years' => 1,
            'is_open_to_work' => true,
        ]);
        $otherProfile->skills()->attach($react->id, ['proficiency' => 'beginner']);

        Sanctum::actingAs($employer);

        $response = $this->getJson('/api/v1/candidates?skills=laravel&city=Lahore&min_experience_years=3&keyword=Laravel');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchProfile->id)
            ->assertJsonMissing(['resume_path']);
    }

    public function test_status_transition_dispatches_queued_after_commit_notification_and_logs_activity(): void
    {
        Notification::fake();

        $employer = User::factory()->create(['role' => 'employer']);
        $candidate = User::factory()->create(['role' => 'candidate']);
        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'TechCorp',
            'slug' => 'techcorp',
        ]);
        $opportunity = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'Backend Engineer',
            'slug' => 'backend-engineer',
            'description' => 'API role',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'status' => OpportunityStatus::Published,
        ]);
        $application = Application::query()->create([
            'opportunity_id' => $opportunity->id,
            'candidate_id' => $candidate->id,
            'status' => ApplicationStatus::Applied,
        ]);

        Sanctum::actingAs($employer);

        $this->patchJson("/api/v1/applications/{$application->id}/status", [
            'status' => 'shortlisted',
            'note' => 'Strong portfolio',
        ])->assertOk();

        Notification::assertSentTo(
            $candidate,
            ApplicationStatusChangedNotification::class,
            function (ApplicationStatusChangedNotification $notification) use ($application): bool {
                return $notification instanceof ShouldQueue
                    && $notification->afterCommit === true
                    && $notification->application->id === $application->id
                    && $notification->fromStatus === 'applied'
                    && $notification->toStatus === 'shortlisted';
            },
        );

        $log = ActivityLog::query()
            ->where('action', 'application.status_changed')
            ->where('subject_id', $application->id)
            ->firstOrFail();

        $this->assertSame($employer->id, $log->actor_id);
        $this->assertSame('shortlisted', $log->metadata['to_status']);

        try {
            $log->update(['action' => 'tampered']);
            $this->fail('Expected LogicException when updating an activity log.');
        } catch (LogicException) {
            // Expected: audit logs are immutable on update.
        }

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_opportunity_publish_close_and_admin_delete_create_activity_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employer = User::factory()->create(['role' => 'employer']);
        $company = Company::query()->create([
            'owner_id' => $employer->id,
            'name' => 'Acme Ltd',
            'slug' => 'acme-ltd',
        ]);
        $opportunity = Opportunity::query()->create([
            'company_id' => $company->id,
            'title' => 'QA Engineer',
            'slug' => 'qa-engineer',
            'description' => 'Testing role',
            'type' => 'full_time',
            'work_mode' => 'onsite',
            'status' => OpportunityStatus::Draft,
        ]);

        Sanctum::actingAs($employer);

        $this->putJson("/api/v1/opportunities/{$opportunity->id}", [
            'status' => 'published',
        ])->assertOk();

        $this->putJson("/api/v1/opportunities/{$opportunity->id}", [
            'status' => 'closed',
        ])->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $employer->id,
            'action' => 'opportunity.published',
            'subject_id' => $opportunity->id,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $employer->id,
            'action' => 'opportunity.closed',
            'subject_id' => $opportunity->id,
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/opportunities/{$opportunity->id}")->assertNoContent();

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.opportunity_deleted',
            'subject_id' => $opportunity->id,
        ]);
    }

    public function test_resume_upload_uses_private_disk_uuid_and_strict_validation(): void
    {
        $disk = Storage::fake('local');

        $candidate = User::factory()->create(['role' => 'candidate']);
        Sanctum::actingAs($candidate);

        // Reject non-PDF/DOCX file
        $invalidFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');
        $this->postJson('/api/v1/candidate/resume', ['resume' => $invalidFile])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['resume']);

        // Reject executable/active files unconditionally
        foreach (
            [
                ['shell.php', 'application/x-httpd-php'],
                ['payload.html', 'text/html'],
                ['xss.svg', 'image/svg+xml'],
            ] as [$filename, $mimeType]
        ) {
            $maliciousFile = UploadedFile::fake()->create($filename, 10, $mimeType);
            $this->postJson('/api/v1/candidate/resume', ['resume' => $maliciousFile])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['resume']);
        }

        // Reject file larger than 5MB (5121 KB)
        $oversizedFile = UploadedFile::fake()->create('big.pdf', 5121, 'application/pdf');
        $this->postJson('/api/v1/candidate/resume', ['resume' => $oversizedFile])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['resume']);

        // Accept valid PDF
        $validPdf = UploadedFile::fake()->create('my-cv.pdf', 200, 'application/pdf');
        $response = $this->postJson('/api/v1/candidate/resume', ['resume' => $validPdf]);

        $response->assertCreated()
            ->assertJsonPath('has_resume', true)
            ->assertJsonMissing(['resume_path']);

        $profile = $candidate->candidateProfile()->firstOrFail();
        $this->assertNotNull($profile->resume_path);
        $this->assertStringStartsWith("resumes/{$candidate->id}/", $profile->resume_path);
        $this->assertTrue(Str::isUuid(pathinfo($profile->resume_path, PATHINFO_FILENAME)));
        $disk->assertExists($profile->resume_path);
    }

    public function test_resume_download_is_policy_gated(): void
    {
        Storage::fake('local');

        $candidate = User::factory()->create(['role' => 'candidate']);
        $otherCandidate = User::factory()->create(['role' => 'candidate']);
        $employer = User::factory()->create(['role' => 'employer']);
        $admin = User::factory()->create(['role' => 'admin']);

        $fakePath = "resumes/{$candidate->id}/".Str::uuid().'.pdf';
        Storage::disk('local')->put($fakePath, '%PDF-1.4 fake content');

        $profile = CandidateProfile::query()->create([
            'user_id' => $candidate->id,
            'is_open_to_work' => false,
            'resume_path' => $fakePath,
            'resume_original_name' => 'cv.pdf',
        ]);

        // Unrelated candidate -> 403
        Sanctum::actingAs($otherCandidate);
        $this->get("/api/v1/candidates/{$profile->id}/resume")->assertForbidden();

        // Employer with no application and private profile -> 403
        Sanctum::actingAs($employer);
        $this->get("/api/v1/candidates/{$profile->id}/resume")->assertForbidden();

        // Owner candidate -> 200 with nosniff header
        Sanctum::actingAs($candidate);
        $this->get("/api/v1/candidates/{$profile->id}/resume")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Admin -> 200
        Sanctum::actingAs($admin);
        $this->get("/api/v1/candidates/{$profile->id}/resume")->assertOk();
    }
}

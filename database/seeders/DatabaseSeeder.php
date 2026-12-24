<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with synthetic training data.
     */
    public function run(): void
    {
        $password = Hash::make('Password123!');

        User::query()->create([
            'name' => 'Portal Admin',
            'email' => 'admin@placement.local',
            'password' => $password,
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $employerOne = User::query()->create([
            'name' => 'Sara Employer',
            'email' => 'employer1@placement.local',
            'password' => $password,
            'role' => 'employer',
            'email_verified_at' => now(),
        ]);

        $employerTwo = User::query()->create([
            'name' => 'Bilal Employer',
            'email' => 'employer2@placement.local',
            'password' => $password,
            'role' => 'employer',
            'email_verified_at' => now(),
        ]);

        $candidateOne = User::query()->create([
            'name' => 'Ali Candidate',
            'email' => 'candidate1@placement.local',
            'password' => $password,
            'role' => 'candidate',
            'email_verified_at' => now(),
        ]);

        $candidateTwo = User::query()->create([
            'name' => 'Ayesha Candidate',
            'email' => 'candidate2@placement.local',
            'password' => $password,
            'role' => 'candidate',
            'email_verified_at' => now(),
        ]);

        $skillNames = ['PHP', 'Laravel', 'Vue.js', 'MySQL', 'Tailwind CSS', 'TypeScript'];
        $skills = collect($skillNames)->map(fn (string $name): Skill => Skill::query()->create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]));

        $profileOne = CandidateProfile::query()->create([
            'user_id' => $candidateOne->id,
            'headline' => 'Full-Stack Laravel & Vue Developer',
            'bio' => 'Building clean web applications with PHP 8.3 and Vue 3.',
            'education' => [['degree' => 'BS Computer Science', 'institution' => 'Demo University', 'year' => 2025]],
            'experience' => [['title' => 'Backend Intern', 'company' => 'Demo Tech', 'years' => 1]],
            'experience_years' => 1,
            'location' => 'Lahore',
            'is_open_to_work' => true,
        ]);
        $profileOne->skills()->attach([
            $skills[0]->id => ['proficiency' => 'advanced'],
            $skills[1]->id => ['proficiency' => 'intermediate'],
            $skills[2]->id => ['proficiency' => 'intermediate'],
        ]);

        $profileTwo = CandidateProfile::query()->create([
            'user_id' => $candidateTwo->id,
            'headline' => 'Frontend Engineer (Vue 3 & Tailwind)',
            'bio' => 'Focused on accessible UI and Inertia.js SPAs.',
            'education' => [['degree' => 'BS Software Engineering', 'institution' => 'Sample Institute', 'year' => 2024]],
            'experience' => [['title' => 'Junior Frontend Dev', 'company' => 'Sample Studio', 'years' => 2]],
            'experience_years' => 2,
            'location' => 'Karachi',
            'is_open_to_work' => true,
        ]);
        $profileTwo->skills()->attach([
            $skills[2]->id => ['proficiency' => 'advanced'],
            $skills[4]->id => ['proficiency' => 'advanced'],
            $skills[5]->id => ['proficiency' => 'intermediate'],
        ]);

        $companyOne = Company::query()->create([
            'owner_id' => $employerOne->id,
            'name' => 'Placement Labs',
            'slug' => 'placement-labs',
            'industry' => 'Software',
            'website' => 'https://placement-labs.example.com',
            'location' => 'Lahore',
            'description' => 'Synthetic verified technology company.',
            'is_verified' => true,
        ]);

        $companyTwo = Company::query()->create([
            'owner_id' => $employerTwo->id,
            'name' => 'Horizon Systems',
            'slug' => 'horizon-systems',
            'industry' => 'FinTech',
            'website' => 'https://horizon-systems.example.com',
            'location' => 'Islamabad',
            'description' => 'Synthetic unverified company.',
            'is_verified' => false,
        ]);

        $oppOne = Opportunity::query()->create([
            'company_id' => $companyOne->id,
            'title' => 'Junior Laravel Developer',
            'slug' => 'junior-laravel-developer',
            'description' => 'Build RESTful and Inertia.js features using Laravel 13.',
            'type' => 'full_time',
            'work_mode' => 'hybrid',
            'location' => 'Lahore',
            'salary_min' => 80000,
            'salary_max' => 120000,
            'status' => 'published',
            'deadline_at' => now()->addDays(30)->toDateString(),
        ]);
        $oppOne->skills()->attach([
            $skills[0]->id => ['is_required' => true],
            $skills[1]->id => ['is_required' => true],
            $skills[3]->id => ['is_required' => false],
        ]);

        $oppTwo = Opportunity::query()->create([
            'company_id' => $companyOne->id,
            'title' => 'Vue 3 Frontend Intern',
            'slug' => 'vue-3-frontend-intern',
            'description' => 'Assist in building Tailwind CSS + Vue 3 components.',
            'type' => 'internship',
            'work_mode' => 'remote',
            'location' => 'Remote',
            'salary_min' => 35000,
            'salary_max' => 50000,
            'status' => 'published',
            'deadline_at' => now()->addDays(20)->toDateString(),
        ]);
        $oppTwo->skills()->attach([
            $skills[2]->id => ['is_required' => true],
            $skills[4]->id => ['is_required' => true],
        ]);

        Opportunity::query()->create([
            'company_id' => $companyTwo->id,
            'title' => 'Backend Engineer (Draft)',
            'slug' => 'backend-engineer-draft',
            'description' => 'Draft role for testing scopeActive and ownership policies.',
            'type' => 'full_time',
            'work_mode' => 'onsite',
            'location' => 'Islamabad',
            'status' => 'draft',
        ]);

        $appOne = Application::query()->create([
            'opportunity_id' => $oppOne->id,
            'candidate_id' => $candidateOne->id,
            'status' => 'shortlisted',
            'cover_note' => 'Excited to apply for the Junior Laravel Developer role.',
        ]);

        ApplicationStatusHistory::query()->create([
            'application_id' => $appOne->id,
            'from_status' => null,
            'to_status' => 'applied',
            'changed_by' => $candidateOne->id,
            'note' => 'Initial application submitted.',
            'created_at' => now()->subDay(),
        ]);

        ApplicationStatusHistory::query()->create([
            'application_id' => $appOne->id,
            'from_status' => 'applied',
            'to_status' => 'shortlisted',
            'changed_by' => $employerOne->id,
            'note' => 'Strong Laravel fundamentals.',
            'created_at' => now(),
        ]);
    }
}

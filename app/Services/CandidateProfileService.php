<?php

namespace App\Services;

use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CandidateProfileService
{
    /**
     * Create or update a candidate's profile and sync skills.
     *
     * @param  array<string, mixed>  $data
     */
    public function upsert(User $candidate, array $data): CandidateProfile
    {
        return DB::transaction(function () use ($candidate, $data): CandidateProfile {
            $skills = $data['skills'] ?? null;
            unset($data['skills']);

            $profile = CandidateProfile::query()->updateOrCreate(
                ['user_id' => $candidate->id],
                $data,
            );

            if (is_array($skills)) {
                $syncData = [];
                foreach ($skills as $item) {
                    $syncData[(int) $item['skill_id']] = [
                        'proficiency' => $item['proficiency'] ?? 'intermediate',
                    ];
                }
                $profile->skills()->sync($syncData);
            }

            return $profile->load('skills');
        });
    }
}

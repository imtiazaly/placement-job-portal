<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\User;

class CandidateProfilePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function downloadResume(User $user, CandidateProfile $candidateProfile): bool
    {
        if ($candidateProfile->user_id === $user->id) {
            return true;
        }

        if (! $user->isEmployer()) {
            return false;
        }

        if ($candidateProfile->is_open_to_work) {
            return true;
        }

        return Application::query()
            ->where('candidate_id', $candidateProfile->user_id)
            ->whereHas('opportunity.company', fn ($q) => $q->where('owner_id', $user->id))
            ->exists();
    }
}

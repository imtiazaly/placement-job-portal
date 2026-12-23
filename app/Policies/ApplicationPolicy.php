<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isCandidate() || $user->isEmployer();
    }

    public function view(User $user, Application $application): bool
    {
        return $application->candidate_id === $user->id
            || ($user->isEmployer() && $application->opportunity->company->owner_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isCandidate();
    }

    public function update(User $user, Application $application): bool
    {
        return $user->isEmployer() && $application->opportunity->company->owner_id === $user->id;
    }

    public function delete(User $user, Application $application): bool
    {
        return $user->isCandidate() && $application->candidate_id === $user->id;
    }
}

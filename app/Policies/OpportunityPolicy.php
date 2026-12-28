<?php

namespace App\Policies;

use App\Enums\OpportunityStatus;
use App\Models\Opportunity;
use App\Models\User;

class OpportunityPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Opportunity $opportunity): bool
    {
        if ($opportunity->status === OpportunityStatus::Published) {
            return true;
        }

        return $user !== null
            && $user->isEmployer()
            && $opportunity->company->owner_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isEmployer();
    }

    public function update(User $user, Opportunity $opportunity): bool
    {
        return $user->isEmployer() && $opportunity->company->owner_id === $user->id;
    }

    public function delete(User $user, Opportunity $opportunity): bool
    {
        return $user->isEmployer() && $opportunity->company->owner_id === $user->id;
    }
}

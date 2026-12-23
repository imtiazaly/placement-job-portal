<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Company $company): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isEmployer();
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isEmployer() && $company->owner_id === $user->id;
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->isEmployer() && $company->owner_id === $user->id;
    }
}

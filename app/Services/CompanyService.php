<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Str;

class CompanyService
{
    /**
     * Create a new company owned by the given employer.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $owner, array $data): Company
    {
        return Company::query()->create([
            ...$data,
            'owner_id' => $owner->id,
            'slug' => $this->uniqueSlug((string) $data['name']),
        ]);
    }

    /**
     * Update an existing company.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Company $company, array $data): Company
    {
        if (isset($data['name']) && $data['name'] !== $company->name) {
            $data['slug'] = $this->uniqueSlug((string) $data['name'], $company->id);
        }

        $company->update($data);

        return $company->refresh();
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (
            Company::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}

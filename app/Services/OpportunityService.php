<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Opportunity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OpportunityService
{
    /**
     * Create a new opportunity for a company and sync optional skills.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(Company $company, array $data): Opportunity
    {
        return DB::transaction(function () use ($company, $data): Opportunity {
            $skills = $data['skills'] ?? null;
            unset($data['skills']);

            $opportunity = Opportunity::query()->create([
                ...$data,
                'company_id' => $company->id,
                'slug' => $this->uniqueSlug((string) $data['title']),
            ]);

            if (is_array($skills)) {
                $this->syncSkills($opportunity, $skills);
            }

            return $opportunity->load(['company', 'skills']);
        });
    }

    /**
     * Update an existing opportunity and sync optional skills.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Opportunity $opportunity, array $data): Opportunity
    {
        return DB::transaction(function () use ($opportunity, $data): Opportunity {
            $skills = $data['skills'] ?? null;
            unset($data['skills']);

            if (isset($data['title']) && $data['title'] !== $opportunity->title) {
                $data['slug'] = $this->uniqueSlug((string) $data['title'], $opportunity->id);
            }

            $opportunity->update($data);

            if (is_array($skills)) {
                $this->syncSkills($opportunity, $skills);
            }

            return $opportunity->refresh()->load(['company', 'skills']);
        });
    }

    public function delete(Opportunity $opportunity): void
    {
        $opportunity->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $skills
     */
    private function syncSkills(Opportunity $opportunity, array $skills): void
    {
        $syncData = [];
        foreach ($skills as $item) {
            $syncData[(int) $item['skill_id']] = [
                'is_required' => (bool) ($item['is_required'] ?? true),
            ];
        }
        $opportunity->skills()->sync($syncData);
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (
            Opportunity::query()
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

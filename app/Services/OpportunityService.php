<?php

namespace App\Services;

use App\Enums\OpportunityStatus;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OpportunityService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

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

            if ($opportunity->status === OpportunityStatus::Published) {
                $actor = Auth::user();
                $this->activityLogger->log(
                    $actor instanceof User ? $actor : null,
                    'opportunity.published',
                    $opportunity,
                    [
                        'title' => $opportunity->title,
                        'status' => $opportunity->status->value,
                        'moderated_by_admin' => $actor instanceof User && $actor->isAdmin(),
                    ],
                );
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

            $previousStatus = $opportunity->status->value;

            if (isset($data['title']) && $data['title'] !== $opportunity->title) {
                $data['slug'] = $this->uniqueSlug((string) $data['title'], $opportunity->id);
            }

            $opportunity->update($data);

            if (is_array($skills)) {
                $this->syncSkills($opportunity, $skills);
            }

            $opportunity->refresh();
            $newStatus = $opportunity->status->value;

            if ($newStatus !== $previousStatus) {
                $actor = Auth::user();
                $isAdmin = $actor instanceof User && $actor->isAdmin();

                $action = match ($opportunity->status) {
                    OpportunityStatus::Published => 'opportunity.published',
                    OpportunityStatus::Closed => 'opportunity.closed',
                    default => 'opportunity.status_changed',
                };

                $this->activityLogger->log(
                    $actor instanceof User ? $actor : null,
                    $action,
                    $opportunity,
                    [
                        'from_status' => $previousStatus,
                        'to_status' => $newStatus,
                        'moderated_by_admin' => $isAdmin,
                    ],
                );
            }

            return $opportunity->load(['company', 'skills']);
        });
    }

    public function delete(Opportunity $opportunity): void
    {
        $actor = Auth::user();
        $isAdmin = $actor instanceof User && $actor->isAdmin();

        $this->activityLogger->log(
            $actor instanceof User ? $actor : null,
            $isAdmin ? 'admin.opportunity_deleted' : 'opportunity.deleted',
            $opportunity,
            [
                'title' => $opportunity->title,
                'status' => $opportunity->status->value,
                'moderated_by_admin' => $isAdmin,
            ],
        );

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

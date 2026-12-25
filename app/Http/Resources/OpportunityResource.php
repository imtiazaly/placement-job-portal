<?php

namespace App\Http\Resources;

use App\Models\Opportunity;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Opportunity
 */
class OpportunityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'type' => $this->type,
            'work_mode' => $this->work_mode,
            'location' => $this->location,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'status' => $this->status->value,
            'deadline_at' => $this->deadline_at?->toDateString(),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'skills' => $this->whenLoaded('skills', fn () => $this->skills->map(function ($skill): array {
                $pivot = $skill->relationLoaded('pivot') ? $skill->getRelation('pivot') : null;

                return [
                    'id' => $skill->id,
                    'name' => $skill->name,
                    'is_required' => $pivot instanceof Pivot ? (bool) $pivot->getAttribute('is_required') : false,
                ];
            })),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

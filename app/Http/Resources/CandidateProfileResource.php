<?php

namespace App\Http\Resources;

use App\Models\CandidateProfile;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CandidateProfile
 */
class CandidateProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'headline' => $this->headline,
            'bio' => $this->bio,
            'education' => $this->education,
            'experience' => $this->experience,
            'experience_years' => $this->experience_years,
            'location' => $this->location,
            'resume_url' => $this->resume_url,
            'has_resume' => $this->resume_path !== null,
            'is_open_to_work' => $this->is_open_to_work,
            'skills' => $this->whenLoaded('skills', fn () => $this->skills->map(function ($skill): array {
                $pivot = $skill->relationLoaded('pivot') ? $skill->getRelation('pivot') : null;

                return [
                    'id' => $skill->id,
                    'name' => $skill->name,
                    'proficiency' => $pivot instanceof Pivot ? $pivot->getAttribute('proficiency') : null,
                ];
            })),
            'user' => new UserResource($this->whenLoaded('user')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'opportunity_id' => $this->opportunity_id,
            'candidate_id' => $this->candidate_id,
            'status' => $this->status->value,
            'cover_note' => $this->cover_note,
            'resume_snapshot_url' => $this->resume_snapshot_url,
            'opportunity' => new OpportunityResource($this->whenLoaded('opportunity')),
            'candidate' => new UserResource($this->whenLoaded('candidate')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ApplyOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCandidate() || $this->user()?->isAdmin();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'cover_note' => ['nullable', 'string', 'max:5000'],
            'resume_snapshot_url' => ['nullable', 'url', 'max:2048'],
        ];
    }
}

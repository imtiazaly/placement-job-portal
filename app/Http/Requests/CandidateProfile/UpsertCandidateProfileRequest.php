<?php

namespace App\Http\Requests\CandidateProfile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertCandidateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCandidate() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'education' => ['nullable', 'array'],
            'education.*.degree' => ['required_with:education', 'string', 'max:255'],
            'education.*.institution' => ['required_with:education', 'string', 'max:255'],
            'education.*.year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'experience' => ['nullable', 'array'],
            'experience.*.title' => ['required_with:experience', 'string', 'max:255'],
            'experience.*.company' => ['required_with:experience', 'string', 'max:255'],
            'experience.*.years' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'experience_years' => ['sometimes', 'integer', 'min:0', 'max:60'],
            'location' => ['nullable', 'string', 'max:255'],
            'resume_url' => ['nullable', 'url', 'max:500'],
            'is_open_to_work' => ['sometimes', 'boolean'],
            'skills' => ['sometimes', 'array'],
            'skills.*.skill_id' => ['required', 'integer', 'exists:skills,id'],
            'skills.*.proficiency' => ['sometimes', 'string', Rule::in(['beginner', 'intermediate', 'advanced'])],
        ];
    }
}

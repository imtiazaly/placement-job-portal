<?php

namespace App\Http\Requests\Opportunity;

use Illuminate\Foundation\Http\FormRequest;

class ApplyToOpportunityRequest extends FormRequest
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
            'cover_letter' => ['required', 'string', 'min:20', 'max:3000'],
            'resume' => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover_letter.required' => 'Please write a short cover letter explaining why you are a good fit.',
            'cover_letter.min' => 'Your cover letter should be at least 20 characters.',
            'resume.mimes' => 'Only PDF resumes are accepted.',
            'resume.max' => 'Your resume file must not exceed 2 MB.',
        ];
    }
}

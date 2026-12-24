<?php

namespace App\Http\Requests\Opportunity;

use App\Models\Opportunity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $opportunity = $this->route('opportunity');

        if (! $opportunity instanceof Opportunity) {
            return false;
        }

        $opportunity->loadMissing('company');

        return $this->user()?->can('update', $opportunity) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:10000'],
            'type' => ['sometimes', 'required', 'string', Rule::in(['full_time', 'part_time', 'internship', 'contract'])],
            'work_mode' => ['sometimes', 'required', 'string', Rule::in(['onsite', 'remote', 'hybrid'])],
            'location' => ['nullable', 'string', 'max:255'],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => ['nullable', 'integer', 'gte:salary_min'],
            'status' => ['sometimes', 'string', Rule::in(['draft', 'published', 'paused', 'closed'])],
            'deadline_at' => ['nullable', 'date'],
            'skills' => ['sometimes', 'array'],
            'skills.*.skill_id' => ['required', 'integer', 'exists:skills,id'],
            'skills.*.is_required' => ['sometimes', 'boolean'],
        ];
    }
}

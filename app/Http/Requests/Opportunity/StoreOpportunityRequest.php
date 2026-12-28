<?php

namespace App\Http\Requests\Opportunity;

use App\Models\Opportunity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Opportunity::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'type' => ['required', 'string', Rule::in(['full_time', 'part_time', 'internship', 'contract'])],
            'work_mode' => ['required', 'string', Rule::in(['onsite', 'remote', 'hybrid'])],
            'location' => ['nullable', 'string', 'max:255'],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => ['nullable', 'integer', 'gte:salary_min'],
            'status' => ['sometimes', 'string', Rule::in(['draft', 'published', 'paused', 'closed'])],
            'deadline_at' => ['nullable', 'date', 'after_or_equal:today'],
            'skills' => ['sometimes', 'array'],
            'skills.*.skill_id' => ['required', 'integer', 'exists:skills,id'],
            'skills.*.is_required' => ['sometimes', 'boolean'],
        ];
    }
}

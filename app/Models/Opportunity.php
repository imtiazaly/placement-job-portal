<?php

namespace App\Models;

use App\Enums\OpportunityStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property OpportunityStatus $status
 * @property Carbon|null $deadline_at
 */
class Opportunity extends Model
{
    protected $fillable = [
        'company_id',
        'title',
        'slug',
        'description',
        'type',
        'work_mode',
        'location',
        'salary_min',
        'salary_max',
        'status',
        'deadline_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'status' => OpportunityStatus::class,
            'deadline_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'opportunity_skill')
            ->withPivot('is_required');
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * @param  Builder<Opportunity>  $query
     * @return Builder<Opportunity>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', OpportunityStatus::Published->value)
            ->where(function (Builder $q): void {
                $q->whereNull('deadline_at')
                    ->orWhereDate('deadline_at', '>=', now()->toDateString());
            });
    }

    /**
     * @param  Builder<Opportunity>  $query
     * @return Builder<Opportunity>
     */
    public function scopeForCompany(Builder $query, Company|int $company): Builder
    {
        $companyId = $company instanceof Company ? $company->id : $company;

        return $query->where('company_id', $companyId);
    }
}

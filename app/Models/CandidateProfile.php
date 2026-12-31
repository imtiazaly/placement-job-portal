<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CandidateProfile extends Model
{
    protected $fillable = [
        'user_id',
        'headline',
        'bio',
        'education',
        'experience',
        'experience_years',
        'location',
        'resume_url',
        'resume_path',
        'resume_original_name',
        'is_open_to_work',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'education' => 'array',
            'experience' => 'array',
            'experience_years' => 'integer',
            'is_open_to_work' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'candidate_skill')
            ->withPivot('proficiency');
    }

    /**
     * Restrict queries to candidates who opted in to employer discovery.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<CandidateProfile>  $query
     * @return \Illuminate\Database\Eloquent\Builder<CandidateProfile>
     */
    public function scopeOpenToWork($query)
    {
        return $query->where('is_open_to_work', true);
    }
}

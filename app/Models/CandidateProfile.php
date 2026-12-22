<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CandidateProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'headline',
        'bio',
        'education',
        'experience',
        'experience_years',
        'location',
        'resume_url',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'candidate_skill')
            ->withPivot('proficiency');
    }
}

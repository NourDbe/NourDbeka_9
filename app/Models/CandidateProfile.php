<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CandidateProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'headline',
        'bio',
        'years_of_experience',
        'education',
        'city',
        'country',
        'portfolio_url',
        'linkedin_url',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skills(): BelongsToMany
{
    return $this->belongsToMany(
        Skill::class,
        'candidate_profile_skill'
    )->withTimestamps();
}

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
    public function applications(): HasMany
{
    return $this->hasMany(JobApplication::class);
}
}

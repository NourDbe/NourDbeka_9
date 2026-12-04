<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Skill extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'category',
    ];

    public function candidateProfiles(): BelongsToMany
    {
        return $this->belongsToMany(
            CandidateProfile::class,
            'candidate_profile_skill'
        );
    }

    public function jobPostings(): BelongsToMany
    {
        return $this->belongsToMany(
            JobPosting::class,
            'job_posting_skill'
        );
    }
}

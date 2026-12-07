<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class JobApplication extends Model
{
    protected $fillable = [
        'cover_letter',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'applied_at' => 'datetime',
        ];
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function candidateProfile(): BelongsTo
    {
        return $this->belongsTo(CandidateProfile::class);
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function scopeForCandidate(
        Builder $query,
        int $candidateProfileId
    ): Builder {
        return $query->where('candidate_profile_id', $candidateProfileId);
    }

    public function scopeForCompany(
        Builder $query,
        int $companyId
    ): Builder {
        return $query->whereHas('jobPosting', function (Builder $query) use ($companyId) {
            $query->where('company_id', $companyId);
        });
    }

    public function scopeWithDetails(Builder $query): Builder
    {
        return $query->with([
            'jobPosting:id,company_id,title,slug,city,country',
            'candidateProfile:id,user_id,headline,city,country',
            'candidateProfile.user:id,name,email',
        ]);
    }
}

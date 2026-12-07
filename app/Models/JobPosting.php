<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosting extends Model
{
    use SoftDeletes;
    protected $attributes = [
    'status' => 'draft',
];

    protected $fillable = [
        'company_id',
        'title',
        'slug',
        'description',
        'requirements',
        'salary_min',
        'salary_max',
        'salary_currency',
        'city',
        'country',
        'employment_type',
        'application_deadline',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'employment_type' => EmploymentType::class,
            'application_deadline' => 'date',
            'published_at' => 'datetime',
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}

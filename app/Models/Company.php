<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;


class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'industry',
        'website',
        'email',
        'phone',
        'address',
        'city',
        'country',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
        ];
    }
    public function jobPostings(): HasMany
{
    return $this->hasMany(JobPosting::class);
}
public function users(): HasMany
{
    return $this->hasMany(User::class);
}
public function auditLogs(): MorphMany
{
    return $this->morphMany(AuditLog::class, 'auditable');
}
}

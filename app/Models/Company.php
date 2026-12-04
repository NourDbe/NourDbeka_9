<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}

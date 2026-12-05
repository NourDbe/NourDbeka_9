<?php

namespace App\Services;

use App\Models\JobPosting;
use Illuminate\Database\Eloquent\Builder;

class JobSearchService
{
    public function search(array $filters)
    {
        return JobPosting::query()
            ->where('status', 'published')

            ->when($filters['keyword'] ?? null, function (Builder $query, $keyword) {
                $query->where(function (Builder $q) use ($keyword) {
                    $q->where('title', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%");
                });
            })

            ->when($filters['city'] ?? null, function (Builder $query, $city) {
                $query->where('city', $city);
            })

            ->when($filters['employment_type'] ?? null, function (Builder $query, $type) {
                $query->where('employment_type', $type);
            })

            ->when($filters['salary_min'] ?? null, function (Builder $query, $salary) {
                $query->where('salary_max', '>=', $salary);
            })

            ->when($filters['skill'] ?? null, function (Builder $query, $skill) {
                $query->whereHas('skills', function (Builder $q) use ($skill) {
                    $q->where('slug', $skill);
                });
            })

            ->latest()
            ->paginate($filters['per_page'] ?? 10);
    }
}

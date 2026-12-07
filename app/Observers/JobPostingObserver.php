<?php

namespace App\Observers;

use App\Models\JobPosting;
use Illuminate\Support\Str;

class JobPostingObserver
{
    public function creating(JobPosting $jobPosting): void
    {
        if (empty($jobPosting->slug)) {
            $baseSlug = Str::slug($jobPosting->title);
            $slug = $baseSlug;
            $counter = 1;

            while (
                JobPosting::withTrashed()
                    ->where('slug', $slug)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            $jobPosting->slug = $slug;
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\JobStatus;
use App\Models\JobPosting;
use Illuminate\Console\Command;

class ExpireJobPostings extends Command
{
    protected $signature = 'jobs:expire';

    protected $description = 'Expire published jobs past their application deadline';

    public function handle(): int
    {
        $jobs = JobPosting::query()
            ->where('status', JobStatus::PUBLISHED->value)
            ->whereNotNull('application_deadline')
            ->whereDate('application_deadline', '<', today())
            ->get();

        foreach ($jobs as $job) {
            $job->status = JobStatus::EXPIRED;
            $job->save();
        }

        $this->info("{$jobs->count()} job(s) expired successfully.");

        return self::SUCCESS;
    }
}

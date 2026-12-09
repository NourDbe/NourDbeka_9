<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Notifications\WeeklyCompanyDigestNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendWeeklyCompanyDigest extends Command
{
    protected $signature = 'companies:weekly-digest';

    protected $description = 'Send weekly activity digest to companies';

    public function handle(): int
    {
        $weekStart = now()->startOfWeek();

        $companies = Company::with('users')->get();

        foreach ($companies as $company) {
            $publishedJobs = JobPosting::where('company_id', $company->id)
                ->where('status', 'published')
                ->count();

            $newApplications = JobApplication::whereHas(
                'jobPosting',
                fn ($query) => $query->where('company_id', $company->id)
            )
                ->where('applied_at', '>=', $weekStart)
                ->count();

            $notification = new WeeklyCompanyDigestNotification(
                companyName: $company->name,
                publishedJobs: $publishedJobs,
                newApplications: $newApplications
            );

            if ($company->users->isNotEmpty()) {
                Notification::send($company->users, $notification);
            } elseif ($company->email) {
                Notification::route('mail', $company->email)
                    ->notify($notification);
            }
        }

        $this->info("Weekly digest processed for {$companies->count()} companies.");

        return self::SUCCESS;
    }
}

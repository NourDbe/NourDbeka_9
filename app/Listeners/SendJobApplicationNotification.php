<?php

namespace App\Listeners;

use App\Events\JobApplicationSubmitted;
use App\Models\JobApplication;
use App\Notifications\NewJobApplicationNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendJobApplicationNotification implements ShouldQueue
{
    public string $queue = 'notifications';

    public int $tries = 3;

    public int $timeout = 60;

    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function handle(JobApplicationSubmitted $event): void
    {
        $application = JobApplication::with([
            'jobPosting.company.users',
            'candidateProfile.user',
        ])->findOrFail($event->applicationId);

        $company = $application->jobPosting?->company;

        if (! $company) {
            return;
        }

        $candidateName = $application->candidateProfile?->user?->name
            ?? 'A candidate';

        $notification = new NewJobApplicationNotification(
            candidateName: $candidateName,
            jobTitle: $application->jobPosting->title,
            applicationId: $application->id
        );

        $recipients = $company->users;

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, $notification);

            return;
        }

        if ($company->email) {
            Notification::route('mail', $company->email)
                ->notify($notification);
        }
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WeeklyCompanyDigestNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $companyName,
        private readonly int $publishedJobs,
        private readonly int $newApplications
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Weekly Forsa Company Digest')
            ->greeting('Hello '.$this->companyName.'!')
            ->line('Here is your weekly activity summary.')
            ->line('Published jobs: '.$this->publishedJobs)
            ->line('New applications this week: '.$this->newApplications)
            ->line('Thank you for using Forsa.')
            ->salutation('Forsa Job Board');
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewJobApplicationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $candidateName,
        private readonly string $jobTitle,
        private readonly int $applicationId
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New job application received')
            ->greeting('Hello!')
            ->line('A new candidate has applied for one of your jobs.')
            ->line('Job: ' . $this->jobTitle)
            ->line('Candidate: ' . $this->candidateName)
            ->line('Application ID: ' . $this->applicationId)
            ->line('Please log in to your Forsa account to review the application.')
            ->salutation('Forsa Job Board');
    }
}

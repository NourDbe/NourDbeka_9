<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\NewJobApplicationNotification;
use Tests\TestCase;

class NewJobApplicationNotificationTest extends TestCase
{
    public function test_notification_contains_application_details(): void
    {
        $user = new User();

        $notification = new NewJobApplicationNotification(
            candidateName: 'Test Candidate',
            jobTitle: 'Backend Laravel Developer',
            applicationId: 123
        );

        $mail = $notification->toMail($user);

        $this->assertSame(
            'New job application received',
            $mail->subject
        );

        $this->assertContains(
            'Job: Backend Laravel Developer',
            $mail->introLines
        );

        $this->assertContains(
            'Candidate: Test Candidate',
            $mail->introLines
        );

        $this->assertContains(
            'Application ID: 123',
            $mail->introLines
        );
    }
}

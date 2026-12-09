<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\UserRole;
use App\Events\JobApplicationSubmitted;
use App\Listeners\SendJobApplicationNotification;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use App\Notifications\NewJobApplicationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendJobApplicationNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_users_receive_notification_for_new_application(): void
    {
        Notification::fake();

        // Create company
        $company = Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'email' => 'hr@test.com',
            'country' => 'Syria',
        ]);

        // Create company user
        $companyUser = User::factory()->create();
        $companyUser->role = UserRole::COMPANY;
        $companyUser->company_id = $company->id;
        $companyUser->save();

        // Create candidate
        $candidateUser = User::factory()->create([
            'name' => 'Test Candidate',
        ]);

        $candidateProfile = CandidateProfile::create([
            'user_id' => $candidateUser->id,
            'headline' => 'Backend Developer',
            'years_of_experience' => 2,
            'country' => 'Syria',
        ]);

        // Create published job
        $jobPosting = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Laravel Backend Developer',
            'slug' => 'laravel-backend-developer',
            'description' => 'Laravel developer position.',
            'employment_type' => EmploymentType::FULL_TIME,
            'status' => JobStatus::PUBLISHED,
        ]);

        // Create application
        $application = new JobApplication();

$application->job_posting_id = $jobPosting->id;
$application->status = ApplicationStatus::SUBMITTED;
$application->cover_letter = 'I am interested in this position.';
$application->applied_at = now();

$candidateProfile->applications()->save($application);

        // Execute listener
        $listener = new SendJobApplicationNotification();

        $listener->handle(
            new JobApplicationSubmitted($application->id)
        );

        // Assert notification was sent
        Notification::assertSentTo(
            $companyUser,
            NewJobApplicationNotification::class,
            function ($notification, $channels) use ($companyUser): bool {
                $mail = $notification->toMail($companyUser);

                return in_array('mail', $channels)
                    && $mail->subject === 'New job application received'
                    && in_array(
                        'Job: Laravel Backend Developer',
                        $mail->introLines
                    )
                    && in_array(
                        'Candidate: Test Candidate',
                        $mail->introLines
                    )
                    && in_array(
                        'Application ID: 1',
                        $mail->introLines
                    );
            }
        );
    }
}

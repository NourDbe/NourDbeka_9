<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\UserRole;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use App\Notifications\WeeklyCompanyDigestNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendWeeklyCompanyDigestCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_digest_to_company_users(): void
    {
        Notification::fake();

        $company = $this->createCompany('Test Company', 'hr@test.com');
        $companyUser = $this->createCompanyUser($company);

        $this->createPublishedJob($company);

        $this->artisan('companies:weekly-digest')
            ->expectsOutput('Weekly digest processed for 1 companies.')
            ->assertExitCode(0);

        Notification::assertSentTo(
            $companyUser,
            WeeklyCompanyDigestNotification::class,
            function ($notification, $channels): bool {
                $mail = $notification->toMail(new \stdClass());

                return in_array('mail', $channels, true)
                    && $mail->subject === 'Your Weekly Forsa Company Digest'
                    && in_array('Published jobs: 1', $mail->introLines, true)
                    && in_array('New applications this week: 0', $mail->introLines, true);
            }
        );
    }

    public function test_it_sends_digest_to_company_email_when_no_users_exist(): void
    {
        Notification::fake();

        $this->createCompany('Email Company', 'contact@test.com');

        $this->artisan('companies:weekly-digest')
            ->expectsOutput('Weekly digest processed for 1 companies.')
            ->assertExitCode(0);

        Notification::assertSentOnDemand(
            WeeklyCompanyDigestNotification::class,
            function ($notification, $channels, $notifiable): bool {
                $mail = $notification->toMail(new \stdClass());

                return in_array('mail', $channels, true)
                    && $notifiable->routes['mail'] === 'contact@test.com'
                    && $mail->greeting === 'Hello Email Company!';
            }
        );
    }

    public function test_it_does_not_send_digest_when_company_has_no_email_or_users(): void
    {
        Notification::fake();

        $this->createCompany('No Contact Company', null);

        $this->artisan('companies:weekly-digest')
            ->expectsOutput('Weekly digest processed for 1 companies.')
            ->assertExitCode(0);

        Notification::assertNothingSent();
    }

    public function test_it_counts_only_published_jobs_and_applications_from_this_week(): void
    {
        Notification::fake();

        $company = $this->createCompany('Stats Company', 'stats@test.com');
        $companyUser = $this->createCompanyUser($company);

        $publishedJob = $this->createPublishedJob($company);

        $draftJob = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Draft Job',
            'slug' => 'draft-job',
            'description' => 'Draft description.',
            'employment_type' => EmploymentType::FULL_TIME,
        ]);

        $draftJob->status = JobStatus::DRAFT;
        $draftJob->save();

        $candidate = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $candidate->id,
            'headline' => 'Backend Developer',
            'years_of_experience' => 2,
            'country' => 'Syria',
        ]);

        $application = new JobApplication();
        $application->job_posting_id = $publishedJob->id;
        $application->status = ApplicationStatus::SUBMITTED;
        $application->cover_letter = 'Test application.';
        $application->applied_at = now();

        $profile->applications()->save($application);

        $this->artisan('companies:weekly-digest')
            ->assertExitCode(0);

        Notification::assertSentTo(
            $companyUser,
            WeeklyCompanyDigestNotification::class,
            function ($notification): bool {
                $mail = $notification->toMail(new \stdClass());

                return in_array('Published jobs: 1', $mail->introLines, true)
                    && in_array('New applications this week: 1', $mail->introLines, true);
            }
        );
    }

    private function createCompany(string $name, ?string $email): Company
    {
        return Company::create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'email' => $email,
            'country' => 'Syria',
        ]);
    }

    private function createCompanyUser(Company $company): User
    {
        $user = User::factory()->create();

        $user->role = UserRole::COMPANY;
        $user->company_id = $company->id;
        $user->save();

        return $user;
    }

    private function createPublishedJob(Company $company): JobPosting
    {
        $job = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Laravel Developer',
            'slug' => 'laravel-developer',
            'description' => 'Laravel developer position.',
            'employment_type' => EmploymentType::FULL_TIME,
        ]);

        $job->status = JobStatus::PUBLISHED;
        $job->save();

        return $job;
    }
}

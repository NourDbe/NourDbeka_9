<?php

namespace Tests\Unit;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Services\ApplicationStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApplicationStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeTestApplication(): JobApplication
    {
        $companyId = DB::table('companies')->insertGetId([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userId = DB::table('users')->insertGetId([
            'name' => 'Test Candidate',
            'email' => 'candidate@example.com',
            'password' => Hash::make('password123'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $profileId = DB::table('candidate_profiles')->insertGetId([
            'user_id' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $jobId = DB::table('job_postings')->insertGetId([
            'company_id' => $companyId,
            'title' => 'Backend Developer',
            'slug' => 'backend-developer',
            'description' => 'Test job description',
            'salary_currency' => 'USD',
            'country' => 'Syria',
            'employment_type' => 'full_time',
            'status' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $applicationId = DB::table('job_applications')->insertGetId([
            'job_posting_id' => $jobId,
            'candidate_profile_id' => $profileId,
            'status' => 'submitted',
            'applied_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return JobApplication::findOrFail($applicationId);
    }

    public function test_submitted_application_can_move_to_under_review(): void
    {
        $application = $this->makeTestApplication();

        $service = new ApplicationStatusService();

        $result = $service->update(
            $application,
            ApplicationStatus::UNDER_REVIEW
        );

        $this->assertEquals(
            ApplicationStatus::UNDER_REVIEW,
            $result->fresh()->status
        );
    }

    public function test_submitted_application_cannot_be_accepted_directly(): void
    {
       $application = $this->makeTestApplication();

        $service = new ApplicationStatusService();

        $this->expectException(ValidationException::class);

        $service->update(
            $application,
            ApplicationStatus::ACCEPTED
        );
    }
    public function test_under_review_application_can_move_to_interview(): void
{
    $application = $this->makeTestApplication();
    $application->status = ApplicationStatus::UNDER_REVIEW;
    $application->save();

    $service = new ApplicationStatusService();

    $result = $service->update(
        $application,
        ApplicationStatus::INTERVIEW
    );

    $this->assertEquals(
        ApplicationStatus::INTERVIEW,
        $result->fresh()->status
    );
}

public function test_accepted_application_cannot_move_to_rejected(): void
{
    $application = $this->makeTestApplication();
    $application->status = ApplicationStatus::ACCEPTED;
    $application->save();

    $service = new ApplicationStatusService();

    $this->expectException(\Illuminate\Validation\ValidationException::class);

    $service->update(
        $application,
        ApplicationStatus::REJECTED
    );
}
}

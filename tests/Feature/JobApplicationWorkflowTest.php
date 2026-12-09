<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\UserRole;
use App\Listeners\SendJobApplicationNotification;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class JobApplicationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_submit_application_and_notification_is_queued_once(): void
    {
        Queue::fake();

        $company = Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'email' => 'hr@test.com',
            'country' => 'Syria',
        ]);

        $candidate = User::factory()->create();

        $candidate->role = UserRole::CANDIDATE;
        $candidate->save();

        CandidateProfile::create([
            'user_id' => $candidate->id,
            'headline' => 'Backend Developer',
            'years_of_experience' => 2,
            'country' => 'Syria',
        ]);

        $jobPosting = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Laravel Backend Developer',
            'slug' => 'laravel-backend-developer',
            'description' => 'Laravel developer position.',
            'employment_type' => EmploymentType::FULL_TIME,
        ]);

        // Set the status explicitly to preserve mass-assignment protection.
        $jobPosting->status = JobStatus::PUBLISHED;
        $jobPosting->save();

        $response = $this->actingAs($candidate, 'sanctum')
            ->postJson(
                "/api/v1/jobs/{$jobPosting->id}/applications",
                [
                    'cover_letter' => 'I am interested in this position.',
                ]
            );

        $response->assertCreated();

        $this->assertDatabaseHas('job_applications', [
            'job_posting_id' => $jobPosting->id,
            'status' => ApplicationStatus::SUBMITTED->value,
            'cover_letter' => 'I am interested in this position.',
        ]);

        $queuedListeners = Queue::pushed(CallQueuedListener::class)
            ->filter(function ($job): bool {
                return $job->class === SendJobApplicationNotification::class
                    && $job->method === 'handle';
            });

        $this->assertSame(
            1,
            $queuedListeners->count(),
            'The notification listener should be queued exactly once.'
        );
    }
}

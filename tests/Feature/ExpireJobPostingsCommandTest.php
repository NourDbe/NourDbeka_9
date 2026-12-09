<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireJobPostingsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_expires_published_jobs_with_past_deadlines(): void
    {
        $company = Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'email' => 'hr@test.com',
            'country' => 'Syria',
        ]);

        $job = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Expired Job',
            'slug' => 'expired-job',
            'description' => 'Test description.',
            'employment_type' => EmploymentType::FULL_TIME,
            'application_deadline' => today()->subDay(),
        ]);

        $job->status = JobStatus::PUBLISHED;
        $job->save();

        $this->artisan('jobs:expire')
            ->expectsOutput('1 job(s) expired successfully.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('job_postings', [
            'id' => $job->id,
            'status' => JobStatus::EXPIRED->value,
        ]);
    }

    public function test_it_does_not_expire_jobs_with_future_deadlines(): void
    {
        $company = Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'email' => 'hr@test.com',
            'country' => 'Syria',
        ]);

        $job = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Active Job',
            'slug' => 'active-job',
            'description' => 'Test description.',
            'employment_type' => EmploymentType::FULL_TIME,
            'application_deadline' => today()->addDays(5),
        ]);

        $job->status = JobStatus::PUBLISHED;
        $job->save();

        $this->artisan('jobs:expire')
            ->expectsOutput('0 job(s) expired successfully.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('job_postings', [
            'id' => $job->id,
            'status' => JobStatus::PUBLISHED->value,
        ]);
    }

    public function test_it_does_not_expire_closed_jobs(): void
    {
        $company = Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'email' => 'hr@test.com',
            'country' => 'Syria',
        ]);

        $job = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Closed Job',
            'slug' => 'closed-job',
            'description' => 'Test description.',
            'employment_type' => EmploymentType::FULL_TIME,
            'application_deadline' => today()->subDay(),
        ]);

        $job->status = JobStatus::CLOSED;
        $job->save();

        $this->artisan('jobs:expire')
            ->expectsOutput('0 job(s) expired successfully.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('job_postings', [
            'id' => $job->id,
            'status' => JobStatus::CLOSED->value,
        ]);
    }
}

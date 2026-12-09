<?php

namespace Tests\Unit;

use App\Enums\ApplicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserRole;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use App\Policies\JobApplicationPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobApplicationPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(): Company
    {
        return Company::create([
            'name' => 'Test Company',
            'slug' => fake()->unique()->slug(),
            'country' => 'Syria',
        ]);
    }

    private function createCandidate(): array
    {
        $user = User::factory()->create([
            'role' => UserRole::CANDIDATE,
        ]);

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
            'headline' => 'Backend Developer',
        ]);

        return [$user, $profile];
    }

    private function makeJobApplication(
    CandidateProfile $profile,
    Company $company,
    JobStatus $status = JobStatus::PUBLISHED
): JobApplication {
    $job = JobPosting::create([
        'company_id' => $company->id,
        'title' => 'Backend Developer',
        'slug' => fake()->unique()->slug(),
        'description' => 'Laravel developer position',
        'employment_type' => 'full_time',
    ]);

    $job->status = $status;
    $job->save();

    $application = new JobApplication();
    $application->job_posting_id = $job->id;
    $application->candidate_profile_id = $profile->id;
    $application->status = ApplicationStatus::SUBMITTED;
    $application->applied_at = now();
    $application->save();

    return $application;
}

    public function test_admin_can_view_any_application(): void
    {
        [, $profile] = $this->createCandidate();
        $company = $this->createCompany();
        $application = $this->makeJobApplication($profile, $company);

        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $this->assertTrue(
            (new JobApplicationPolicy())->view($admin, $application)
        );
    }

    public function test_candidate_can_view_only_own_application(): void
    {
        [$owner, $profile] = $this->createCandidate();
        [$anotherCandidate] = $this->createCandidate();

        $application = $this->makeJobApplication(
            $profile,
            $this->createCompany()
        );

        $policy = new JobApplicationPolicy();

        $this->assertTrue($policy->view($owner, $application));
        $this->assertFalse($policy->view($anotherCandidate, $application));
    }

    public function test_company_can_view_applications_for_its_jobs_only(): void
    {
        [, $profile] = $this->createCandidate();

        $company = $this->createCompany();
        $otherCompany = $this->createCompany();

        $application = $this->makeJobApplication($profile, $company);

        $companyUser = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $company->id,
        ]);

        $otherCompanyUser = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $otherCompany->id,
        ]);

        $policy = new JobApplicationPolicy();

        $this->assertTrue($policy->view($companyUser, $application));
        $this->assertFalse($policy->view($otherCompanyUser, $application));
    }

    public function test_only_admin_or_owning_company_can_update_status(): void
    {
        [, $profile] = $this->createCandidate();

        $company = $this->createCompany();
        $otherCompany = $this->createCompany();

        $application = $this->makeJobApplication($profile, $company);

        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $companyUser = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $company->id,
        ]);

        $otherCompanyUser = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $otherCompany->id,
        ]);

        $candidate = User::factory()->create([
            'role' => UserRole::CANDIDATE,
        ]);

        $policy = new JobApplicationPolicy();

        $this->assertTrue($policy->updateStatus($admin, $application));
        $this->assertTrue($policy->updateStatus($companyUser, $application));
        $this->assertFalse($policy->updateStatus($otherCompanyUser, $application));
        $this->assertFalse($policy->updateStatus($candidate, $application));
    }

    public function test_only_owner_candidate_can_withdraw_application(): void
    {
        [$owner, $profile] = $this->createCandidate();
        [$anotherCandidate] = $this->createCandidate();

        $application = $this->makeJobApplication(
            $profile,
            $this->createCompany()
        );

        $policy = new JobApplicationPolicy();

        $this->assertTrue($policy->withdraw($owner, $application));
        $this->assertFalse($policy->withdraw($anotherCandidate, $application));

        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $this->assertFalse($policy->withdraw($admin, $application));
    }

    public function test_candidate_can_create_application_only_with_profile_for_published_job(): void
    {
        [$candidate] = $this->createCandidate();

        $company = $this->createCompany();

        $publishedJob = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Published Job',
            'slug' => fake()->unique()->slug(),
            'description' => 'Published job description',
            'employment_type' => 'full_time',
            'status' => JobStatus::PUBLISHED,
        ]);
        $publishedJob->status = JobStatus::PUBLISHED;
        $publishedJob->save();

        $draftJob = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Draft Job',
            'slug' => fake()->unique()->slug(),
            'description' => 'Draft job description',
            'employment_type' => 'full_time',
            'status' => JobStatus::DRAFT,
        ]);

        $candidateWithoutProfile = User::factory()->create([
            'role' => UserRole::CANDIDATE,
        ]);

        $policy = new JobApplicationPolicy();

        $this->assertTrue($policy->create($candidate, $publishedJob));
        $this->assertFalse($policy->create($candidate, $draftJob));
        $this->assertFalse($policy->create($candidateWithoutProfile, $publishedJob));

        $this->assertFalse(
            $policy->create(
                User::factory()->create(['role' => UserRole::COMPANY]),
                $publishedJob
            )
        );
    }
}


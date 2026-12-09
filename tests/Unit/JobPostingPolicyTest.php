<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\User;
use App\Policies\JobPostingPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobPostingPolicyTest extends TestCase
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

    private function createJob(Company $company): JobPosting
    {
        return JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Backend Developer',
            'slug' => fake()->unique()->slug(),
            'description' => 'Laravel developer position',
            'employment_type' => 'full_time',
        ]);
    }

    public function test_any_user_can_view_jobs(): void
    {
        $company = $this->createCompany();
        $job = $this->createJob($company);

        $policy = new JobPostingPolicy();

        $user = User::factory()->create();

        $this->assertTrue($policy->viewAny($user));
        $this->assertTrue($policy->view($user, $job));
    }

    public function test_admin_can_create_jobs(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $this->assertTrue(
            (new JobPostingPolicy())->create($admin)
        );
    }

    public function test_company_with_company_id_can_create_jobs(): void
    {
        $company = $this->createCompany();

        $companyUser = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $company->id,
        ]);

        $this->assertTrue(
            (new JobPostingPolicy())->create($companyUser)
        );
    }

    public function test_candidate_and_company_without_company_id_cannot_create_jobs(): void
    {
        $candidate = User::factory()->create([
            'role' => UserRole::CANDIDATE,
        ]);

        $companyWithoutId = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => null,
        ]);

        $policy = new JobPostingPolicy();

        $this->assertFalse($policy->create($candidate));
        $this->assertFalse($policy->create($companyWithoutId));
    }

    public function test_admin_can_update_and_delete_any_job(): void
    {
        $job = $this->createJob($this->createCompany());

        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $policy = new JobPostingPolicy();

        $this->assertTrue($policy->update($admin, $job));
        $this->assertTrue($policy->delete($admin, $job));
    }

    public function test_company_can_update_and_delete_its_own_job_only(): void
    {
        $company = $this->createCompany();
        $otherCompany = $this->createCompany();

        $job = $this->createJob($company);

        $owner = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $company->id,
        ]);

        $otherOwner = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $otherCompany->id,
        ]);

        $policy = new JobPostingPolicy();

        $this->assertTrue($policy->update($owner, $job));
        $this->assertTrue($policy->delete($owner, $job));

        $this->assertFalse($policy->update($otherOwner, $job));
        $this->assertFalse($policy->delete($otherOwner, $job));
    }
}

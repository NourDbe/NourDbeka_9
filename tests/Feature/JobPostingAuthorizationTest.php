<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobPostingAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_job(): void
    {
        $response = $this->postJson('/api/v1/jobs', []);

        $response->assertUnauthorized();
    }

    public function test_candidate_cannot_create_job(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::CANDIDATE,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/jobs', []);

        $response->assertForbidden();
    }

    public function test_company_can_create_job_for_its_company(): void
    {
        $company = Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'country' => 'Syria',
        ]);

        $user = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $company->id,
        ]);

        $user->refresh();

        $this->assertEquals(UserRole::COMPANY, $user->role);
        $this->assertEquals($company->id, $user->company_id);
        $this->assertTrue($user->company()->exists());
        $this->assertTrue(
            $user->can('create', JobPosting::class),
            'Company user is not authorized to create jobs.'
        );

        $response = $this->actingAs($user)->postJson('/api/v1/jobs', [
            'title' => 'Backend Laravel Developer',
            'description' => 'We need a Laravel developer.',
            'salary_currency' => 'USD',
            'country' => 'Syria',
            'employment_type' => 'full_time',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('job_postings', [
            'title' => 'Backend Laravel Developer',
            'company_id' => $company->id,
        ]);
    }
}

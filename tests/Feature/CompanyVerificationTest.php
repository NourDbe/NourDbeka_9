<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(): Company
    {
        return Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'country' => 'Syria',
        ]);
    }

    private function createUser(
        UserRole $role,
        ?int $companyId = null
    ): User {
        $user = User::factory()->create();

        $user->role = $role;
        $user->company_id = $companyId;
        $user->save();

        return $user;
    }

    public function test_admin_can_verify_company_and_audit_is_created(): void
    {
        $company = $this->createCompany();
        $admin = $this->createUser(UserRole::ADMIN);

        Sanctum::actingAs($admin);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/verification",
            ['is_verified' => true]
        );

        $response->assertOk()
            ->assertJsonPath('data.is_verified', true);

        $company->refresh();

        $this->assertTrue($company->is_verified);

        $audit = AuditLog::where('auditable_type', Company::class)
            ->where('auditable_id', $company->id)
            ->firstOrFail();

        $this->assertEquals($admin->id, $audit->user_id);
        $this->assertEquals(
            'company_verification_updated',
            $audit->action
        );

        $this->assertSame(
            ['is_verified' => false],
            $audit->old_values
        );

        $this->assertSame(
            ['is_verified' => true],
            $audit->new_values
        );
    }

    public function test_company_user_cannot_verify_company(): void
    {
        $company = $this->createCompany();

        $user = $this->createUser(
            UserRole::COMPANY,
            $company->id
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/verification",
            ['is_verified' => true]
        );

        $response->assertForbidden();

        $this->assertFalse($company->fresh()->is_verified);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_verification_requires_boolean_value(): void
    {
        $company = $this->createCompany();
        $admin = $this->createUser(UserRole::ADMIN);

        Sanctum::actingAs($admin);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/verification",
            ['is_verified' => 'invalid']
        );

        $response->assertUnprocessable();

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_repeating_same_verification_does_not_create_duplicate_audit(): void
    {
        $company = $this->createCompany();
        $admin = $this->createUser(UserRole::ADMIN);

        Sanctum::actingAs($admin);

        $this->patchJson(
            "/api/v1/companies/{$company->id}/verification",
            ['is_verified' => false]
        )->assertOk();

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_candidate_user_cannot_verify_company(): void
{
    $company = $this->createCompany();

    $candidate = $this->createUser(UserRole::CANDIDATE);

    Sanctum::actingAs($candidate);

    $response = $this->patchJson(
        "/api/v1/companies/{$company->id}/verification",
        ['is_verified' => true]
    );

    $response->assertForbidden();

    $this->assertFalse($company->fresh()->is_verified);

    $this->assertDatabaseCount('audit_logs', 0);
}

public function test_guest_cannot_verify_company(): void
{
    $company = $this->createCompany();

    $response = $this->patchJson(
        "/api/v1/companies/{$company->id}/verification",
        ['is_verified' => true]
    );

    $response->assertUnauthorized();

    $this->assertFalse($company->fresh()->is_verified);

    $this->assertDatabaseCount('audit_logs', 0);
}
}

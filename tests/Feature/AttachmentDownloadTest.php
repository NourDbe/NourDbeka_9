<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Attachment;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    private function assertAttachmentsTableExists(): void
    {
        $this->assertTrue(
            Schema::connection('sqlite')->hasTable('attachments'),
            'Attachments table is missing in SQLite testing database.'
        );
    }

    private function createCompany(): Company
    {
        return Company::create([
            'name' => fake()->company(),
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

    private function createCv(
        CandidateProfile $profile,
        User $uploader
    ): Attachment {
        $path = 'cvs/' . fake()->uuid() . '.pdf';

        Storage::disk('private')->put(
            $path,
            "%PDF-1.4\nTest PDF content"
        );

        return $profile->attachments()->create([
            'uploaded_by' => $uploader->id,
            'original_name' => 'candidate-cv.pdf',
            'file_name' => basename($path),
            'disk' => 'private',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => Storage::disk('private')->size($path),
        ]);
    }

    private function createJobApplication(
        CandidateProfile $profile,
        Company $company
    ): JobApplication {
        $job = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Backend Developer',
            'slug' => fake()->unique()->slug(),
            'description' => 'Laravel developer position',
            'requirements' => 'PHP and Laravel',
            'city' => 'Damascus',
            'country' => 'Syria',
            'employment_type' => 'full_time',
            'application_deadline' => now()->addMonth(),
        ]);

        $application = new JobApplication();

        $application->job_posting_id = $job->id;
        $application->candidate_profile_id = $profile->id;
        $application->status = ApplicationStatus::SUBMITTED;
        $application->applied_at = now();

        $application->save();

        return $application;
    }

    public function test_candidate_can_download_own_cv(): void
    {
        $this->assertAttachmentsTableExists();

        [$candidate, $profile] = $this->createCandidate();

        $attachment = $this->createCv($profile, $candidate);

        $this->actingAs($candidate, 'sanctum')
            ->getJson("/api/v1/attachments/{$attachment->id}/download")
            ->assertOk()
            ->assertDownload('candidate-cv.pdf');
    }

    public function test_candidate_cannot_download_another_candidates_cv(): void
    {
        $this->assertAttachmentsTableExists();

        [$owner, $profile] = $this->createCandidate();
        [$anotherCandidate] = $this->createCandidate();

        $attachment = $this->createCv($profile, $owner);

        $this->actingAs($anotherCandidate, 'sanctum')
            ->getJson("/api/v1/attachments/{$attachment->id}/download")
            ->assertForbidden();
    }

    public function test_company_can_download_cv_of_candidate_who_applied_to_its_job(): void
    {
        $this->assertAttachmentsTableExists();

        [$candidate, $profile] = $this->createCandidate();

        $company = $this->createCompany();

        $companyUser = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $company->id,
        ]);

        $this->createJobApplication($profile, $company);

        $attachment = $this->createCv($profile, $candidate);

        $this->actingAs($companyUser, 'sanctum')
            ->getJson("/api/v1/attachments/{$attachment->id}/download")
            ->assertOk()
            ->assertDownload('candidate-cv.pdf');
    }

    public function test_company_cannot_download_cv_of_candidate_who_applied_to_another_company(): void
    {
        $this->assertAttachmentsTableExists();

        [$candidate, $profile] = $this->createCandidate();

        $otherCompany = $this->createCompany();

        $companyUser = User::factory()->create([
            'role' => UserRole::COMPANY,
            'company_id' => $this->createCompany()->id,
        ]);

        $this->createJobApplication($profile, $otherCompany);

        $attachment = $this->createCv($profile, $candidate);

        $this->actingAs($companyUser, 'sanctum')
            ->getJson("/api/v1/attachments/{$attachment->id}/download")
            ->assertForbidden();
    }

    public function test_admin_can_download_any_cv(): void
    {
        $this->assertAttachmentsTableExists();

        [$candidate, $profile] = $this->createCandidate();

        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $attachment = $this->createCv($profile, $candidate);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/attachments/{$attachment->id}/download")
            ->assertOk()
            ->assertDownload('candidate-cv.pdf');
    }
}

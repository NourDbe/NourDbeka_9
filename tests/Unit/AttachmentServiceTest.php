<?php

namespace Tests\Unit;

use App\Contracts\FileScannerInterface;
use App\Models\Attachment;
use App\Models\CandidateProfile;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AttachmentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    private function createProfile(): array
    {
        $user = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
            'headline' => 'Backend Developer',
        ]);

        return [$user, $profile];
    }

    public function test_it_uploads_cv_and_creates_attachment_record(): void
    {
        [$user, $profile] = $this->createProfile();

        $file = UploadedFile::fake()->createWithContent(
            'my-cv.pdf',
            "%PDF-1.4\nTest PDF content"
        );

        $scanner = $this->mock(FileScannerInterface::class);
        $scanner->shouldReceive('scan')
            ->once()
            ->with($file)
            ->andReturn(true);

        $service = app(AttachmentService::class);

        $attachment = $service->uploadCv(
            $file,
            $profile,
            $user->id
        );

        $this->assertInstanceOf(Attachment::class, $attachment);
        $this->assertSame('my-cv.pdf', $attachment->original_name);
        $this->assertSame('private', $attachment->disk);
        $this->assertSame('application/pdf', $attachment->mime_type);
        $this->assertSame($user->id, $attachment->uploaded_by);
        $this->assertStringStartsWith('cvs/', $attachment->path);
        $this->assertStringEndsWith('.pdf', $attachment->file_name);

        Storage::disk('private')->assertExists($attachment->path);

        $this->assertDatabaseHas('attachments', [
            'id' => $attachment->id,
            'attachable_id' => $profile->id,
            'attachable_type' => CandidateProfile::class,
            'uploaded_by' => $user->id,
        ]);
    }

    public function test_it_rejects_file_when_security_scan_fails(): void
    {
        [, $profile] = $this->createProfile();

        $file = UploadedFile::fake()->createWithContent(
            'bad.pdf',
            'Not a valid PDF'
        );

        $scanner = $this->mock(FileScannerInterface::class);
        $scanner->shouldReceive('scan')
            ->once()
            ->with($file)
            ->andReturn(false);

        try {
            app(AttachmentService::class)->uploadCv(
                $file,
                $profile,
                null
            );

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cv', $exception->errors());
        }

        $this->assertDatabaseCount('attachments', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_it_sanitizes_original_file_name(): void
{
    [$user, $profile] = $this->createProfile();

    $tempPath = tempnam(sys_get_temp_dir(), 'cv');

    file_put_contents(
        $tempPath,
        "%PDF-1.4\nTest PDF"
    );

    $file = new UploadedFile(
        $tempPath,
        "../../unsafe\nname.pdf",
        'application/pdf',
        null,
        true
    );

    $scanner = $this->mock(FileScannerInterface::class);
    $scanner->shouldReceive('scan')->once()->andReturn(true);

    $attachment = app(AttachmentService::class)->uploadCv(
        $file,
        $profile,
        $user->id
    );

    $this->assertSame(
        'unsafename.pdf',
        $attachment->original_name
    );

    $this->assertStringNotContainsString(
        '/',
        $attachment->original_name
    );

    @unlink($tempPath);
}

public function test_it_rejects_upload_when_clamav_throws_exception(): void
{
    [, $profile] = $this->createProfile();

    $file = UploadedFile::fake()->createWithContent(
        'test.pdf',
        "%PDF-1.4\nTest PDF content"
    );

    $scanner = $this->mock(FileScannerInterface::class);

    $scanner->shouldReceive('scan')
        ->once()
        ->with($file)
        ->andThrow(new \RuntimeException(
            'Unable to connect to ClamAV on 127.0.0.1:3310'
        ));

    try {
        app(AttachmentService::class)->uploadCv(
            $file,
            $profile,
            null
        );

        $this->fail('Expected validation exception was not thrown.');
    } catch (ValidationException $exception) {
        $this->assertSame(
            'The uploaded file could not be security scanned. Please try again later.',
            $exception->errors()['cv'][0]
        );
    }

    $this->assertDatabaseCount('attachments', 0);

    $this->assertSame(
        [],
        Storage::disk('private')->allFiles()
    );
}

}

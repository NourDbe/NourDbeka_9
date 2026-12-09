<?php

namespace Tests\Unit;

use App\Services\BasicFileScanner;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BasicFileScannerTest extends TestCase
{
    public function test_it_accepts_a_valid_pdf_file(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'valid.pdf',
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj"
        );

        $this->assertTrue(
            (new BasicFileScanner())->scan($file)
        );
    }

    public function test_it_rejects_a_file_without_pdf_signature(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'fake.pdf',
            'This is not a PDF file.'
        );

        $this->assertFalse(
            (new BasicFileScanner())->scan($file)
        );
    }

    public function test_it_rejects_a_non_pdf_file(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'document.txt',
            'Plain text document'
        );

        $this->assertFalse(
            (new BasicFileScanner())->scan($file)
        );
    }
}

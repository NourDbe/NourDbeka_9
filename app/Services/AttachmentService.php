<?php

namespace App\Services;

use App\Contracts\FileScannerInterface;
use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttachmentService
{
    public function __construct(
        private FileScannerInterface $fileScanner
    ) {
    }

    public function uploadCv(
        UploadedFile $file,
        Model $attachable,
        ?int $userId
    ): Attachment {
        // Validate the uploaded file.
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'cv' => 'The uploaded file is invalid.',
            ]);
        }

        // Scan the file using ClamAV.
        try {
            $isClean = $this->fileScanner->scan($file);
        } catch (\Throwable $exception) {
            Log::error('CV security scan failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'cv' => 'The uploaded file could not be security scanned. Please try again later.',
            ]);
        }

        // Reject infected files.
        if (! $isClean) {
            throw ValidationException::withMessages([
                'cv' => 'The uploaded file failed the security scan.',
            ]);
        }

        $disk = 'private';

        $fileName = Str::uuid()->toString() . '.pdf';

        $path = $file->storeAs(
            'cvs',
            $fileName,
            $disk
        );

        if (! $path) {
            throw new RuntimeException(
                'Failed to store CV file.'
            );
        }

        // Sanitize the original file name.
        $originalName = basename(
            str_replace(
                '\\',
                '/',
                $file->getClientOriginalName()
            )
        );

        $originalName = preg_replace(
            '/[\x00-\x1F\x7F]/u',
            '',
            $originalName
        ) ?: 'cv.pdf';

        $originalName = mb_substr(
            $originalName,
            0,
            180
        );

        try {
            return $attachable->attachments()->create([
                'uploaded_by' => $userId,
                'original_name' => $originalName,
                'file_name' => $fileName,
                'disk' => $disk,
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size' => $file->getSize(),
            ]);
        } catch (\Throwable $exception) {
            // Remove the stored file if database insertion fails.
            Storage::disk($disk)->delete($path);

            throw $exception;
        }
    }
}

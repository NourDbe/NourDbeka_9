<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use App\Contracts\FileScannerInterface;
use Illuminate\Validation\ValidationException;


class AttachmentService
{
    public function uploadCv(
        UploadedFile $file,
        Model $attachable,
        ?int $userId
    ): Attachment {
    if (! $file->isValid() || ! $this->fileScanner->scan($file)) {
    throw ValidationException::withMessages([
        'cv' => 'The uploaded file failed the security scan.',
    ]);
}
        $disk = 'private';

        $extension = 'pdf';

        $fileName = Str::uuid()->toString() . '.' . $extension;

        $path = $file->storeAs(
            'cvs',
            $fileName,
            $disk
        );

        if (! $path) {
            throw new RuntimeException('Failed to store CV file.');
        }

        try {
            return $attachable->attachments()->create([
                'uploaded_by' => $userId,
                'original_name' => $file->getClientOriginalName(),
                'file_name' => $fileName,
                'disk' => $disk,
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size' => $file->getSize(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }
    }
    public function __construct(
    private FileScannerInterface $fileScanner
) {

}
}

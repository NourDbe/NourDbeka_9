<?php

namespace App\Services;

use App\Contracts\FileScannerInterface;
use Illuminate\Http\UploadedFile;

class BasicFileScanner implements FileScannerInterface
{
    public function scan(UploadedFile $file): bool
    {
        if (! $file->isValid()) {
            return false;
        }

        // Verify the actual MIME type.
        if ($file->getMimeType() !== 'application/pdf') {
            return false;
        }

        // Verify the PDF signature.
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            return false;
        }

        try {
            $signature = fread($handle, 5);
        } finally {
            fclose($handle);
        }

        return $signature === '%PDF-';
    }
}

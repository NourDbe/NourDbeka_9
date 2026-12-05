<?php

namespace App\Services;

use App\Contracts\FileScannerInterface;
use Illuminate\Http\UploadedFile;

class BasicFileScanner implements FileScannerInterface
{
    public function scan(UploadedFile $file): bool
    {
        return $file->isValid()
            && $file->getMimeType() === 'application/pdf';
    }
}

<?php

namespace App\Services;

use App\Contracts\FileScannerInterface;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class ClamAvFileScanner implements FileScannerInterface
{
    public function scan(UploadedFile $file): bool
    {
        if (! $file->isValid()) {
            return false;
        }

        $host = config('services.clamav.host');
        $port = (int) config('services.clamav.port', 3310);
        $timeout = (float) config('services.clamav.timeout', 10);

        if (! is_string($host) || $host === '') {
            throw new RuntimeException('ClamAV host is not configured.');
        }

        $connection = @fsockopen(
            $host,
            $port,
            $errorCode,
            $errorMessage,
            $timeout
        );

        if (! $connection) {
            throw new RuntimeException(
                "Unable to connect to ClamAV: {$errorMessage}",
                $errorCode
            );
        }

        stream_set_timeout($connection, (int) ceil($timeout));

        try {
            $this->write($connection, "zINSTREAM\0");

            $handle = fopen($file->getRealPath(), 'rb');

            if ($handle === false) {
                throw new RuntimeException('Unable to read uploaded file.');
            }

            try {
                while (! feof($handle)) {
                    $chunk = fread($handle, 8192);

                    if ($chunk === false) {
                        throw new RuntimeException('Failed to read uploaded file.');
                    }

                    if ($chunk === '') {
                        break;
                    }

                    $this->write(
                        $connection,
                        pack('N', strlen($chunk)) . $chunk
                    );
                }
            } finally {
                fclose($handle);
            }

            // A zero-length chunk terminates INSTREAM.
            $this->write($connection, pack('N', 0));

            $response = stream_get_contents($connection);

            $metadata = stream_get_meta_data($connection);

            if ($response === false || ($metadata['timed_out'] ?? false)) {
                throw new RuntimeException('ClamAV scan timed out.');
            }

            $response = trim($response);

            if ($response === 'stream: OK') {
    return true;
}

if (preg_match('/^stream: .+ FOUND$/D', $response) === 1) {
    return false;
}
            throw new RuntimeException(
                'Unexpected ClamAV response: ' . $response
            );
        } finally {
            fclose($connection);
        }
    }

    /**
     * Write all bytes to the socket.
     */
    private function write($connection, string $data): void
    {
        $length = strlen($data);
        $written = 0;

        while ($written < $length) {
            $result = fwrite(
                $connection,
                substr($data, $written)
            );

            if ($result === false || $result === 0) {
                throw new RuntimeException('Failed to send data to ClamAV.');
            }

            $written += $result;
        }
    }
}

<?php

namespace Tests\Unit;

use App\Services\ClamAvFileScanner;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Tests\TestCase;

class ClamAvFileScannerTest extends TestCase
{
    private array $processes = [];
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->processes as [$process, $pipes]) {
            if (is_resource($process)) {
                proc_terminate($process);
            }

            foreach ($pipes as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }

            if (is_resource($process)) {
                proc_close($process);
            }
        }

        foreach ($this->tempFiles as $path) {
            if (file_exists($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    private function startMockClamAv(
    string $response,
    int $delay = 0
): int
    {
        $script = <<<'PHP'
$server = stream_socket_server(
    "tcp://127.0.0.1:0",
    $errno,
    $error
);

if (!$server) {
    fwrite(STDERR, $error);
    exit(1);
}

$address = stream_socket_get_name($server, false);
$port = (int) substr(strrchr($address, ':'), 1);

echo $port . PHP_EOL;
flush();

$client = stream_socket_accept($server, 10);

if (!$client) {
    exit(1);
}

stream_set_timeout($client, 5);

function readExact($stream, $length) {
    $data = '';

    while (strlen($data) < $length) {
        $chunk = fread($stream, $length - strlen($data));

        if ($chunk === false || $chunk === '') {
            return false;
        }

        $data .= $chunk;
    }

    return $data;
}

// Read INSTREAM command.
$command = readExact($client, 10);

if ($command !== "zINSTREAM\0") {
    exit(1);
}

// Read chunks until the zero-length terminating chunk.
while (true) {
    $header = readExact($client, 4);

    if ($header === false) {
        exit(1);
    }

    $length = unpack('N', $header)[1];

    if ($length === 0) {
        break;
    }

    if (readExact($client, $length) === false) {
        exit(1);
    }
}

sleep(DELAY);
fwrite($client, RESPONSE);
fclose($client);
fclose($server);
PHP;

        $script = str_replace(
            'RESPONSE',
            var_export($response, true),
            $script
        );

        $script = str_replace(
    'DELAY',
    (string) $delay,
    $script
);

        $process = proc_open(
            [PHP_BINARY, '-r', $script],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes
        );

        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start mock ClamAV.');
        }

        $this->processes[] = [$process, $pipes];

        stream_set_timeout($pipes[1], 5);

        $port = trim(fgets($pipes[1]));

        if (! ctype_digit($port)) {
            $error = stream_get_contents($pipes[2]);

            throw new RuntimeException(
                'Mock ClamAV failed to start: ' . $error
            );
        }

        return (int) $port;
    }

    private function createPdf(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'clamav');

        file_put_contents(
            $path,
            "%PDF-1.4\nTest PDF content"
        );

        $this->tempFiles[] = $path;

        return new UploadedFile(
            $path,
            'test.pdf',
            'application/pdf',
            null,
            true
        );
    }

    private function configureClamAv(int $port): void
    {
        config([
            'services.clamav.host' => '127.0.0.1',
            'services.clamav.port' => $port,
            'services.clamav.timeout' => 3,
        ]);
    }

    public function test_it_accepts_clean_file(): void
    {
        $port = $this->startMockClamAv("stream: OK\0");

        $this->configureClamAv($port);

        $result = (new ClamAvFileScanner())->scan(
            $this->createPdf()
        );

        $this->assertTrue($result);
    }

    public function test_it_rejects_infected_file(): void
    {
        $port = $this->startMockClamAv(
            "stream: Eicar-Test-Signature FOUND\0"
        );

        $this->configureClamAv($port);

        $result = (new ClamAvFileScanner())->scan(
            $this->createPdf()
        );

        $this->assertFalse($result);
    }

    public function test_it_throws_exception_when_clamav_is_unavailable(): void
    {
        $socket = stream_socket_server(
            'tcp://127.0.0.1:0',
            $errorCode,
            $errorMessage
        );

        $this->assertNotFalse($socket);

        $address = stream_socket_get_name($socket, false);
        $port = (int) substr(strrchr($address, ':'), 1);

        fclose($socket);

        $this->configureClamAv($port);

        $this->expectException(RuntimeException::class);

        (new ClamAvFileScanner())->scan(
            $this->createPdf()
        );
    }
    public function test_it_throws_exception_for_invalid_clamav_response(): void
{
    $port = $this->startMockClamAv("UNKNOWN RESPONSE\0");

    $this->configureClamAv($port);

    $this->expectException(RuntimeException::class);

    (new ClamAvFileScanner())->scan(
        $this->createPdf()
    );
}

public function test_it_throws_exception_when_clamav_times_out(): void
{
    $port = $this->startMockClamAv(
        "stream: OK\0",
        3
    );

    config([
        'services.clamav.host' => '127.0.0.1',
        'services.clamav.port' => $port,
        'services.clamav.timeout' => 1,
    ]);

    $this->expectException(RuntimeException::class);

    (new ClamAvFileScanner())->scan(
        $this->createPdf()
    );
}
}

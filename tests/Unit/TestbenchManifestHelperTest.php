<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

use function bin2hex;
use function file_put_contents;
use function mkdir;
use function random_bytes;
use function str_contains;
use function strpos;
use function substr;
use function sys_get_temp_dir;
use function trim;

use const PHP_BINARY;

final class TestbenchManifestHelperTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/phpstan-manifests-' . bin2hex(random_bytes(8));
        mkdir($this->directory . '/bootstrap/cache', recursive: true);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->directory);
    }

    public function testWorkersAndChildrenUseDifferentSlots(): void
    {
        [$first, $input, $path]              = $this->worker();
        [$second, $secondInput, $secondPath] = $this->worker();

        try {
            self::assertNotSame($path, $secondPath);
            $input->write("SPAWN\n");
            self::assertTrue($first->waitUntil(static fn ($t, $o) => str_contains($o, "\n")), $first->getErrorOutput());
            $position = strpos($first->getOutput(), 'CHILD:');
            self::assertNotFalse($position);
            $childPath = trim(substr($first->getOutput(), $position + 6));
            self::assertNotSame($path, $childPath);
            self::assertNotSame($secondPath, $childPath);
        } finally {
            $input->close();
            $secondInput->close();
            $first->wait();
            $second->wait();
        }
    }

    public function testSlotsAreReusedAfterAWorkerStops(): void
    {
        [$first, $input, $path] = $this->worker();
        $first->stop(0);
        $input->close();
        [$second, $secondInput, $secondPath] = $this->worker();

        try {
            self::assertSame($path, $secondPath);
        } finally {
            $secondInput->close();
            $second->wait();
        }
    }

    public function testConfiguredManifestsArePreserved(): void
    {
        $path = $this->directory . '/bootstrap/cache/custom.php';
        file_put_contents($path, '<?php return [];');
        [$worker, $input, $manifest] = $this->worker($path);

        try {
            self::assertSame($path, $manifest);
        } finally {
            $input->close();
            $worker->wait();
        }

        self::assertFileExists($path);
    }

    /** @return array{Process, InputStream, string} */
    private function worker(string|null $configured = null): array
    {
        $input   = new InputStream();
        $process = new Process(
            [PHP_BINARY, __DIR__ . '/data/testbench-manifest-worker.php', $this->directory],
            env: ['APP_SERVICES_CACHE' => $configured ?? false],
        );
        $process->setInput($input);
        $process->start();
        self::assertTrue($process->waitUntil(static fn ($t, $o) => str_contains($o, "\n")), $process->getErrorOutput());

        return [$process, $input, trim(substr($process->getOutput(), 9))];
    }
}

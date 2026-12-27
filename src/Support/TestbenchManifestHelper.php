<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Illuminate\Support\Env;
use RuntimeException;

use function fclose;
use function flock;
use function fopen;
use function getmypid;
use function sprintf;

use const LOCK_EX;
use const LOCK_NB;

final class TestbenchManifestHelper
{
    /** @var array<string, array{resource, string}> */
    private static array $slots = [];

    private static int|false|null $owner = null;

    private static string|null $assigned = null;

    public static function isolate(string $basePath): void
    {
        $pid = getmypid();

        if (self::$owner !== null && self::$owner !== $pid) {
            foreach (self::$slots as [$lock]) {
                fclose($lock);
            }

            self::$slots = [];

            if (($_SERVER['APP_SERVICES_CACHE'] ?? null) === self::$assigned) {
                unset($_SERVER['APP_SERVICES_CACHE']);
            }

            self::$assigned = null;
        }

        $configured = Env::get('APP_SERVICES_CACHE');

        if ($configured !== null && $configured !== self::$assigned) {
            return;
        }

        $directory = $basePath . '/bootstrap/cache';

        if (! isset(self::$slots[$directory])) {
            self::$slots[$directory] = self::acquire($directory);
        }

        self::$owner                   = $pid;
        self::$assigned                = self::$slots[$directory][1];
        $_SERVER['APP_SERVICES_CACHE'] = self::$assigned;
    }

    /** @return array{resource, string} */
    private static function acquire(string $directory): array
    {
        for ($slot = 0;; $slot++) {
            $path = sprintf('%s/phpstan-laravel-services-%d', $directory, $slot);
            $lock = fopen($path . '.lock', 'c');

            if ($lock === false) {
                throw new RuntimeException('Unable to open the service manifest lock: ' . $path);
            }

            if (flock($lock, LOCK_EX | LOCK_NB, $wouldBlock)) {
                return [$lock, $path . '.php'];
            }

            fclose($lock);

            if (! $wouldBlock) {
                throw new RuntimeException('Unable to lock the service manifest: ' . $path);
            }
        }
    }
}

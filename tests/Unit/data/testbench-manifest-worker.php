<?php

use CalebDW\PhpstanLaravel\Support\TestbenchManifestHelper;
use Illuminate\Support\Env;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

require __DIR__ . '/../../../vendor/autoload.php';

TestbenchManifestHelper::isolate($argv[1]);
echo 'MANIFEST:' . Env::get('APP_SERVICES_CACHE') . "\n";
flush();

if (trim((string) fgets(STDIN)) === 'SPAWN') {
    $input = new InputStream();
    $child = new Process([PHP_BINARY, __FILE__, $argv[1]]);
    $child->setInput($input);
    $child->start();

    if (! $child->waitUntil(fn ($t, $o) => str_contains($o, "\n"))) {
        fwrite(STDERR, $child->getErrorOutput());
        exit(1);
    }

    echo 'CHILD:' . trim(substr($child->getOutput(), 9)) . "\n";
    flush();
    fgets(STDIN);
    $input->close();
    $child->wait();
}

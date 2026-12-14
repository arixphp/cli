<?php

declare(strict_types=1);

use App\Core\Update\CorePackager;

require __DIR__ . DIRECTORY_SEPARATOR . 'CoreUpdate.php';

function readUpdateJson(string $path): array
{
    return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

$separator = DIRECTORY_SEPARATOR;
$imports = "core{$separator}imports.json";
$baseline = $argv[2];
$update = new CoreUpdate(readUpdateJson("{$baseline}{$separator}imports.json"), readUpdateJson("{$baseline}{$separator}composer.lock"));

if ($argv[1] === 'names') {
    echo implode("\n", $update->names()) . "\n";
    exit;
}

$root = $argv[3];
$lock = readUpdateJson("{$root}{$separator}composer.lock");
$changed = $update->changes($lock) !== [];

if ($argv[1] === 'detect') {
    echo $changed ? "changed=true\n" : "changed=false\n";
    exit;
}

if ($argv[1] !== 'verify' || ! $changed) {
    throw new RuntimeException('Expected a core dependency update.');
}

// The publisher reads Git index paths and candidate files as data only.
foreach (explode("\0", stream_get_contents(STDIN)) as $path) {

    if ($path !== '') {
        $update->assertPath($path);
    }
}

$manifest = readUpdateJson("{$root}{$separator}{$imports}");
$update->validate($manifest, $lock);
$trusted = dirname(__DIR__, 2);
$classes = "{$trusted}{$separator}app{$separator}Core{$separator}Update";

require "{$trusted}{$separator}core{$separator}Assets{$separator}AssetPolicy.php";
require "{$classes}{$separator}CoreFiles.php";
require "{$classes}{$separator}CoreDistribution.php";
require "{$classes}{$separator}CorePackager.php";

$distribution = new CorePackager("{$root}{$separator}core", "{$root}{$separator}resources{$separator}core.bundle")->check();
$destinations = array_column($manifest['packages'], 'destination');
$managed = array_filter($distribution->manifest['files'], static fn ($path) => in_array(explode('/', $path)[0], $destinations, true), ARRAY_FILTER_USE_KEY);

if ($managed !== $manifest['files']) {
    throw new RuntimeException('Import hashes do not match the verified bundle.');
}

echo $update->summary($lock);

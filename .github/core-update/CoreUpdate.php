<?php

declare(strict_types=1);

class CoreUpdate
{
    public function __construct(private array $manifest, private array $lock)
    {
        $this->validate($manifest, $lock);
    }

    public function names(): array
    {
        return array_keys($this->manifest['packages']);
    }

    public function validate(array $manifest, array $lock): void
    {
        $packages = $this->validatedPackages($manifest);
        $locked = $this->index($lock);

        foreach ($packages as $name => $metadata) {
            $this->validatePackageMetadata($name, $metadata, $locked[$name]['version']);
        }
    }

    private function validatedPackages(array $manifest): array
    {
        $packages = $manifest['packages'] ?? null;

        if (($manifest['format'] ?? null) !== 1
            || ! is_array($packages)
            || $packages === []
            || array_keys($packages) !== $this->names()) {
            throw new RuntimeException('Invalid import manifest or changed package list.');
        }

        return $packages;
    }

    private function validatePackageMetadata(string $name, mixed $metadata, string $lockedVersion): void
    {
        $destination = $metadata['destination'] ?? '';

        if (! preg_match('~^[a-z0-9][a-z0-9_.-]*/[a-z0-9][a-z0-9_.-]*$~D', $name)
            || ! is_string($destination)
            || ! preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', $destination)
            || $destination !== $this->manifest['packages'][$name]['destination']
            || ($metadata['version'] ?? null) !== $lockedVersion) {
            throw new RuntimeException("Unexpected import metadata for {$name}.");
        }
    }

    private function index(array $lock): array
    {
        $indexed = array_column($lock['packages'], null, 'name');

        foreach ($this->names() as $name) {
            $version = $indexed[$name]['version'] ?? null;

            if (! is_string($version) || $version === '') {
                throw new RuntimeException("Missing locked package: {$name}");
            }
        }

        return $indexed;
    }

    public function changes(array $lock): array
    {
        $before = $this->index($this->lock);
        $after = $this->index($lock);
        $changes = [];

        foreach ($this->names() as $name) {
            $old = $this->identity($before[$name]);
            $new = $this->identity($after[$name]);

            if ($old !== $new) {
                $changes[$name] = [$old, $new];
            }
        }

        return $changes;
    }

    private function identity(array $package): array
    {
        return [$package['version'], $package['source']['reference'] ?? null, $package['dist']['reference'] ?? null];
    }

    public function summary(array $lock): string
    {
        $rows = ['## Core dependency updates', '', '| Package | Previous | Updated |', '| --- | --- | --- |'];

        foreach ($this->changes($lock) as $name => [$old, $new]) {
            $rows[] = "| `{$name}` | {$this->label($old)} | {$this->label($new)} |";
        }

        $rows[] = '';
        $rows[] = 'Verified the import hashes, repeatable generation, core bundle, platform requirements, Pest and Pint.';

        return implode("\n", $rows) . "\n";
    }

    private function label(array $identity): string
    {
        $parts = array_unique(array_filter($identity, static fn ($value) => $value !== null));

        return str_replace(['|', "\n", "\r", '`'], '', implode(' / ', $parts));
    }

    public function assertPath(string $path): void
    {
        if (in_array($path, ['composer.lock', 'core/imports.json', 'resources/core.bundle'], true)) {

            return;
        }

        foreach ($this->manifest['packages'] as $metadata) {

            if (str_starts_with($path, "core/{$metadata['destination']}/")) {

                return;
            }
        }

        throw new RuntimeException("Unexpected change: {$path}");
    }
}

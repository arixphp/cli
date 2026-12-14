<?php

declare(strict_types=1);

namespace Tests\Unit\CoreUpdate;

use CoreUpdate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class CoreUpdateTest extends TestCase
{
    private array $manifest = ['format' => 1, 'packages' => [
        'example/lib' => ['version' => '1.0', 'destination' => 'Lib'],
    ]];

    private array $lock = ['packages' => [
        ['name' => 'example/lib', 'version' => '1.0', 'source' => ['reference' => 'abc']],
        ['name' => 'example/tool', 'version' => '2.0'],
    ]];

    private CoreUpdate $update;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . '.github' . DIRECTORY_SEPARATOR . 'core-update' . DIRECTORY_SEPARATOR . 'CoreUpdate.php';
        $this->update = new CoreUpdate($this->manifest, $this->lock);
    }

    #[Test]
    public function it_ignores_unrelated_changes_and_package_order(): void
    {
        $this->assertSame(['example/lib'], $this->update->names());
        $this->assertSame([], $this->update->changes($this->lock));
        $this->lock['packages'][1]['version'] = '2.1';
        $this->lock['packages'] = array_reverse($this->lock['packages']);
        $this->assertSame([], $this->update->changes($this->lock));
    }

    #[Test]
    public function it_reports_version_and_reference_changes_for_managed_packages(): void
    {
        $next = $this->lock;
        $next['packages'][0]['version'] = '1.1';
        $summary = $this->update->summary($next);
        $this->assertStringContainsString('example/lib', $summary);
        $this->assertStringContainsString('1.0', $summary);
        $this->assertStringContainsString('1.1', $summary);
        $this->assertStringNotContainsString('example/tool', $summary);

        foreach (['source', 'dist'] as $key) {
            $next = $this->lock;
            $next['packages'][0][$key]['reference'] = 'def';
            $this->assertArrayHasKey('example/lib', $this->update->changes($next));
        }
    }

    #[Test]
    public function it_rejects_a_missing_dependency(): void
    {
        $this->expectException(RuntimeException::class);
        $this->update->changes(['packages' => []]);
    }

    #[Test]
    public function it_rejects_a_changed_package_list_before_checking_metadata(): void
    {
        $this->manifest['packages']['example/tool'] = [];
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Invalid import manifest or changed package list.');
        $this->update->validate($this->manifest, $this->lock);
    }

    #[Test]
    public function it_rejects_a_non_string_destination(): void
    {
        $this->manifest['packages']['example/lib']['destination'] = [];
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Unexpected import metadata for example/lib.');
        $this->update->validate($this->manifest, $this->lock);
    }

    #[Test]
    public function it_rejects_stale_imports(): void
    {
        $this->lock['packages'][0]['version'] = '1.1';
        $this->expectException(RuntimeException::class);
        $this->update->validate($this->manifest, $this->lock);
    }

    #[Test]
    public function it_rejects_redirected_destinations(): void
    {
        $this->manifest['packages']['example/lib']['destination'] = 'Http';
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Unexpected import metadata for example/lib.');
        $this->update->validate($this->manifest, $this->lock);
    }

    public static function unexpectedPaths(): array
    {
        return [['app/Other.php'], ['core/Library/File.php'], ['composer.json'], ['.github/workflows/ci.yml']];
    }

    #[Test]
    #[DataProvider('unexpectedPaths')]
    public function it_limits_changes_to_distribution_files(string $unexpected): void
    {
        foreach (['composer.lock', 'core/Lib/File.php', 'core/imports.json', 'resources/core.bundle'] as $path) {
            $this->update->assertPath($path);
        }

        $this->expectException(RuntimeException::class);
        $this->update->assertPath($unexpected);
    }
}

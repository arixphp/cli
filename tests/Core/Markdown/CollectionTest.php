<?php

declare(strict_types=1);

namespace Tests\Core\Markdown;

use Arix\Exceptions\CoreRuntimeException;
use Arix\Markdown\Document;
use Arix\Markdown\DocumentReader;
use Arix\Markdown\InvalidFrontmatter;
use Arix\Markdown\Markdown;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CollectionTest extends TestCase
{
    private string $root;

    private Markdown $markdown;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'arix-content-' . bin2hex(random_bytes(8));
        mkdir($this->root);

        foreach (['en', 'es'] as $locale) {
            mkdir($this->path($locale, 'blog'), 0777, true);
        }

        $this->markdown = new Markdown(new DocumentReader($this->root));
    }

    protected function tearDown(): void
    {
        foreach (['en', 'es'] as $locale) {
            foreach (glob($this->path($locale, 'blog', '*')) ?: [] as $file) {
                unlink($file);
            }

            rmdir($this->path($locale, 'blog'));
            rmdir($this->path($locale));
        }

        rmdir($this->root);
    }

    #[Test]
    public function it_filters_and_paginates_headers_without_rendering_bodies(): void
    {
        $this->write('en', 'beta', "---\ndate: 2026-01-02\ntags: [php]\n---\n## Invalid {#123}\n");
        $this->write('en', 'alpha', "---\ndate: 2026-01-02\ntags: [php]\n---\n## Valid {#anchor}\n");
        $this->write('en', 'draft', "---\ndate: 2026-01-03\ndraft: true\ntags: [php]\n---\n");
        $this->write('es', 'otro', "---\ndate: 2026-01-04\ntags: [php]\n---\n");

        $collection = $this->markdown->collection('blog')->locale('en');
        $query = $collection->whereContains('tags', 'php')
            ->filter(static fn (Document $document): bool => $document->get('draft', false) === false)
            ->orderByDesc('date');

        $this->assertSame(3, $collection->count());
        $this->assertSame(['alpha', 'beta'], array_column($query->get(), 'slug'));

        $first = $query->paginate(1);
        $last = $query->paginate(1, 2);

        $this->assertSame('alpha', $first->items[0]->slug);
        $this->assertSame('beta', $last->items[0]->slug);
        $this->assertSame(2, $last->total);
        $this->assertTrue($first->hasNext());
        $this->assertTrue($last->hasPrevious());
        $this->assertFalse($last->hasNext());
        $this->assertSame([], $query->paginate(1, PHP_INT_MAX)->items);
        $this->assertNull($query->find('draft'));
        $this->assertSame('anchor', $query->find('alpha')->render()->headings(2)[0]->id);
        $this->assertSame([], $this->markdown->collection('missing')->get());
    }

    #[Test]
    public function it_orders_by_metadata_type_direction_and_slug(): void
    {
        $this->write('en', 'missing', '# Missing');
        $this->write('en', 'text', "---\npriority: '1'\n---\n");
        $this->write('en', 'ten', "---\npriority: 10\n---\n");
        $this->write('en', 'two-b', "---\npriority: 2\n---\n");
        $this->write('en', 'two-a', "---\npriority: 2\n---\n");

        $collection = $this->markdown->collection('blog')->locale('en');

        $this->assertSame(
            ['two-a', 'two-b', 'ten', 'text', 'missing'],
            array_column($collection->orderBy('priority')->get(), 'slug'),
        );
        $this->assertSame(
            ['ten', 'two-a', 'two-b', 'text', 'missing'],
            array_column($collection->orderByDesc('priority')->get(), 'slug'),
        );
    }

    #[Test]
    public function it_falls_back_only_for_missing_documents_and_ignores_unrelated_metadata_on_lookup(): void
    {
        $this->write('en', 'article', "---\r\ntitle: Título\r\n---\r\n# Content");
        $this->write('en', 'broken', "---\nnot a mapping\n---\n");

        $query = $this->markdown->collection('blog')->locale('es')->fallback('en');
        $entry = $query->find('article');

        $this->assertSame('en', $entry->locale);
        $this->assertSame('Título', $entry->get('title'));

        $rendered = $entry->render();

        $this->assertSame($entry->frontmatter, $rendered->frontmatter);
        $this->assertEquals($this->markdown->render('en/blog/article.md'), $rendered);
        $this->assertSame([], $query->get());
        $this->assertNull($query->find('../article'));

        $this->write('es', 'article', "---\ntitle: Otro\n---\n");
        $this->assertNull($query->where('title', 'Título')->find('article'));

        $this->expectException(InvalidFrontmatter::class);

        $query->find('broken');
    }

    #[Test]
    public function it_distinguishes_missing_empty_and_invalid_frontmatter(): void
    {
        $this->write('en', 'plain', '# Plain');
        $this->write('en', 'empty', "---\n---");
        $this->write('en', 'invalid', "---\ninvalid\n---\n");
        $this->assertNull($this->markdown->metadata('en/blog/plain.md'));
        $this->assertSame([], $this->markdown->metadata('en/blog/empty.md'));
        $this->assertNull($this->markdown->render('en/blog/invalid.md')->frontmatter);
        $this->assertFalse($this->markdown->exists('en/blog/missing.md'));

        $this->expectException(InvalidFrontmatter::class);
        $this->markdown->metadata('en/blog/invalid.md');
    }

    #[Test]
    public function it_excludes_links_and_noncanonical_slugs_from_discovery(): void
    {
        $this->write('en', 'source', '# Source');
        $this->write('en', 'UPPER', '# Upper');
        $this->write('en', '123', '# Numeric slug');

        if (! @symlink($this->path('en', 'blog', 'source.md'), $this->path('en', 'blog', 'linked.md'))) {
            $this->markTestSkipped('Cannot create symbolic links on this system.');
        }

        $query = $this->markdown->collection('blog')->locale('en');

        $this->assertSame(['123', 'source'], array_column($query->get(), 'slug'));
        $this->assertSame('123', $query->find('123')->slug);
        $this->assertNull($query->find('UPPER'));

        foreach (['render', 'metadata', 'document', 'exists'] as $method) {
            try {
                $this->markdown->{$method}('en/blog/linked.md');
                $this->fail("{$method} accepted a linked document.");
            } catch (CoreRuntimeException $exception) {
                $this->assertSame('Linked Markdown paths are not supported.', $exception->getMessage());
            }
        }

        $this->expectException(CoreRuntimeException::class);
        $query->find('linked');
    }

    private function write(string $locale, string $slug, string $source): void
    {
        file_put_contents($this->path($locale, 'blog', "{$slug}.md"), $source);
    }

    private function path(string ...$parts): string
    {
        return implode(DIRECTORY_SEPARATOR, [$this->root, ...$parts]);
    }
}

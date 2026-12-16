<?php

declare(strict_types=1);

namespace Arix\Markdown;

use Arix\Parsedown\Parsedown;

class Markdown
{
    public function __construct(private readonly DocumentReader $reader) {}

    public function read(string $path): string
    {
        return $this->reader->read($path);
    }

    public function html(string $path): string
    {
        return $this->parse($this->read($path));
    }

    public function render(string $path): RenderedMarkdown
    {
        return $this->renderSource($this->read($path));
    }

    public function metadata(string $path): array|null
    {
        return $this->parseMetadata($path, $this->reader->header($path));
    }

    /** @internal */
    public function parseMetadata(string $path, string $header): array|null
    {
        $frontmatter = Frontmatter::fromSource($header);

        if ($frontmatter->invalid) {
            throw new InvalidFrontmatter("Invalid Markdown frontmatter in {$path}.");
        }

        return $frontmatter->values;
    }

    public function exists(string $path): bool
    {

        return $this->reader->exists($path);
    }

    public function document(string $path, string|null $locale = null): Document
    {

        return new Document(basename($path, '.md'), $path, $locale, $this->metadata($path), $this);
    }

    public function collection(string $name): Collection
    {

        return new Collection($this, $this->reader, $name);
    }

    private function renderSource(string $source): RenderedMarkdown
    {
        $frontmatter = Frontmatter::fromSource($source);
        $source = substr($source, $frontmatter->bodyOffset);

        $parser = new HeadingParser();
        $parser->setSafeMode(true);
        $document = $parser->renderDocument($source);

        return new RenderedMarkdown($document->html, $document->headings, $frontmatter->values);
    }

    public function parse(string $markdown): string
    {
        $parser = new Parsedown();
        $parser->setSafeMode(true);

        return $parser->text($markdown);
    }
}

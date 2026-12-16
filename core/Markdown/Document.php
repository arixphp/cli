<?php

declare(strict_types=1);

namespace Arix\Markdown;

use function array_key_exists;

class Document
{
    public function __construct(
        public readonly string $slug,
        public readonly string $path,
        public readonly string|null $locale,
        public readonly array|null $frontmatter,
        private readonly Markdown $markdown,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {

        return $this->has($key) ? $this->frontmatter[$key] : $default;
    }

    public function has(string $key): bool
    {

        return array_key_exists($key, $this->frontmatter ?? []);
    }

    public function render(): RenderedMarkdown
    {

        return $this->markdown->render($this->path);
    }
}

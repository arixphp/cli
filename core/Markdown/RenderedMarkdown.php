<?php

declare(strict_types=1);

namespace Arix\Markdown;

class RenderedMarkdown
{
    /** @param list<Heading> $headings */
    public function __construct(
        public readonly string $html,
        public readonly array $headings,
        public readonly array|null $frontmatter = null
    ) {}

    /** @return list<Heading> */
    public function headings(int|null $level = null): array
    {

        return $level === null ? $this->headings : array_values(array_filter(
            $this->headings,
            static fn (Heading $heading): bool => $heading->level === $level,
        ));
    }
}

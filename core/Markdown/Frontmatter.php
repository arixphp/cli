<?php

declare(strict_types=1);

namespace Arix\Markdown;

use function strlen;

class Frontmatter
{
    private function __construct(
        public readonly array|null $values,
        public readonly int $bodyOffset,
        public readonly bool $invalid,
    ) {}

    public static function fromSource(string $source): self
    {
        if (! preg_match('/\A---\r?\n(.*?)^---(?:\r?\n|\z)/ms', $source, $matches)) {

            return new self(null, 0, false);
        }

        $values = new Yaml()->parse($matches[1]);

        return new self($values, $values === null ? 0 : strlen($matches[0]), $values === null);
    }
}

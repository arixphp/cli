<?php

declare(strict_types=1);

namespace Arix\Markdown;

class Page
{
    public readonly int $lastPage;

    /** @param list<Document> $items */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
    ) {
        $this->lastPage = max(1, intdiv($total, $perPage) + (int) ($total % $perPage !== 0));
    }

    public function hasPrevious(): bool
    {

        return $this->page > 1;
    }

    public function hasNext(): bool
    {

        return $this->page < $this->lastPage;
    }
}

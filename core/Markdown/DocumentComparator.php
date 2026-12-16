<?php

declare(strict_types=1);

namespace Arix\Markdown;

use function is_float;
use function is_int;
use function is_string;

/** @internal */
class DocumentComparator
{
    /** @param list<array{string, int}> $order */
    public function __construct(private readonly array $order) {}

    public function compare(Document $left, Document $right): int
    {
        foreach ($this->order as [$key, $direction]) {
            $a = $left->get($key);
            $b = $right->get($key);
            $rank = $this->rank($a) <=> $this->rank($b);

            if ($rank !== 0) {
                return $rank;
            }

            $comparison = match ($this->rank($a)) {
                0 => $a <=> $b,
                1 => strcmp($a, $b),
                default => 0,
            };

            if ($comparison !== 0) {
                return $direction * $comparison;
            }
        }

        return strcmp($left->slug, $right->slug);
    }

    private function rank(mixed $value): int
    {
        return match (true) {
            is_int($value), is_float($value) => 0,
            is_string($value) => 1,
            default => 2,
        };
    }
}

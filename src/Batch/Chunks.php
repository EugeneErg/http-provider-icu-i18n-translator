<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Batch;

use function count;

/**
 * Items split into requests a service takes: at most maxItems of them and maxSize together; an item bigger than
 * maxSize goes alone (the service then says whether it takes it).
 */
final readonly class Chunks
{
    /**
     * @param int<1, max> $maxItems
     * @param int<1, max> $maxSize
     */
    public function __construct(
        public int $maxItems,
        public int $maxSize,
    ) {
    }

    /**
     * @template TKey of array-key
     * @template TItem
     *
     * @param array<TKey, TItem> $items
     * @param callable(TItem): int $size
     *
     * @return list<array<TKey, TItem>> the keys kept
     */
    public function split(array $items, callable $size): array
    {
        $chunks = [];
        $chunk = [];
        $total = 0;

        foreach ($items as $key => $item) {
            $itemSize = $size($item);

            if ($chunk !== [] && (count($chunk) === $this->maxItems || $total + $itemSize > $this->maxSize)) {
                $chunks[] = $chunk;
                $chunk = [];
                $total = 0;
            }

            $chunk[$key] = $item;
            $total += $itemSize;
        }

        if ($chunk !== []) {
            $chunks[] = $chunk;
        }

        return $chunks;
    }
}

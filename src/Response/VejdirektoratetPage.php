<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Response;

use Runezj\TrafikClient\Model\VejdirektoratetItem;

/**
 * One offset-paginated page of {@see VejdirektoratetItem} announcements.
 *
 * @implements \IteratorAggregate<int, VejdirektoratetItem>
 */
final class VejdirektoratetPage implements \IteratorAggregate, \Countable
{
    /**
     * @param list<VejdirektoratetItem> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $limit,
        public readonly int $offset,
        public readonly ?int $nextOffset,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $rawItems = $data['items'] ?? [];
        $items = [];
        if (\is_array($rawItems)) {
            foreach ($rawItems as $item) {
                if (\is_array($item)) {
                    $items[] = VejdirektoratetItem::fromArray($item);
                }
            }
        }

        $nextOffset = $data['next_offset'] ?? null;

        return new self(
            items: $items,
            limit: (int) ($data['limit'] ?? 0),
            offset: (int) ($data['offset'] ?? 0),
            nextOffset: $nextOffset === null ? null : (int) $nextOffset,
        );
    }

    public function hasNextPage(): bool
    {
        return $this->nextOffset !== null;
    }

    /** @return \ArrayIterator<int, VejdirektoratetItem> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }
}

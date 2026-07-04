<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Response;

use Runezj\TrafikClient\Model\BusDeparture;

/**
 * The (non-paginated) set of latest bus departures.
 *
 * @implements \IteratorAggregate<int, BusDeparture>
 */
final class BusDeparturesResult implements \IteratorAggregate, \Countable
{
    /**
     * @param list<BusDeparture> $items
     */
    public function __construct(
        public readonly array $items,
        /** Maximum number of rows the API will return (currently 500). */
        public readonly int $limit,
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
                    $items[] = BusDeparture::fromArray($item);
                }
            }
        }

        return new self($items, (int) ($data['limit'] ?? 0));
    }

    /** @return \ArrayIterator<int, BusDeparture> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }
}

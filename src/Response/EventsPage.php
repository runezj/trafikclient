<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Response;

use Runezj\TrafikClient\Model\Post;

/**
 * One page of {@see Post} objects with a keyset cursor.
 *
 * Pass {@see $nextCursor} back as the `cursor` option to fetch the next page.
 * When it is null there are no more pages.
 *
 * @implements \IteratorAggregate<int, Post>
 */
final class EventsPage implements \IteratorAggregate, \Countable
{
    /**
     * @param list<Post> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly ?string $nextCursor,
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
                    $items[] = Post::fromArray($item);
                }
            }
        }

        $nextCursor = $data['next_cursor'] ?? null;

        return new self($items, $nextCursor === null ? null : (string) $nextCursor);
    }

    public function hasNextPage(): bool
    {
        return $this->nextCursor !== null && $this->nextCursor !== '';
    }

    /** @return \ArrayIterator<int, Post> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }
}

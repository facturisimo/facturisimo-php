<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use ArrayIterator;
use Countable;
use Facturisimo\Internal\Data;
use IteratorAggregate;

/**
 * A page of a list.
 *
 * @template T of object
 *
 * @implements IteratorAggregate<int, T>
 */
final class Page implements Countable, IteratorAggregate
{
    /**
     * @param  list<T>  $items
     * @param  string|null  $nextCursor  Send it as `cursor`, with the same filters, for the next page; null on the last page.
     * @param  string|null  $previousCursor  The same for the previous page; null on the first page.
     */
    public function __construct(
        public readonly array $items,
        public readonly int $perPage,
        public readonly ?string $nextCursor,
        public readonly ?string $previousCursor,
    ) {}

    /**
     * @internal
     *
     * @template TItem of object
     *
     * @param  callable(Data): TItem  $make
     * @return self<TItem>
     */
    public static function fromData(Data $data, callable $make): self
    {
        $meta = $data->object('meta');

        return new self(
            array_map($make, $data->objects('data')),
            $meta->int('per_page'),
            $meta->nullableString('next_cursor'),
            $meta->nullableString('prev_cursor'),
        );
    }

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }

    /** The number of items on this page. */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return ArrayIterator<int, T>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }
}

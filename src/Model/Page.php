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
     * @param  int  $total  Of all the pages.
     */
    public function __construct(
        public readonly array $items,
        public readonly int $currentPage,
        public readonly int $lastPage,
        public readonly int $perPage,
        public readonly int $total,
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
            $meta->int('current_page'),
            $meta->int('last_page'),
            $meta->int('per_page'),
            $meta->int('total'),
        );
    }

    public function hasMore(): bool
    {
        return $this->currentPage < $this->lastPage;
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

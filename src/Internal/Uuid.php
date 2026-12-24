<?php

declare(strict_types=1);

namespace Facturisimo\Internal;

use Facturisimo\Exception\InvalidArgumentException;

/**
 * @internal
 */
final class Uuid
{
    /**
     * An empty or wrong id would otherwise reach another endpoint (`/invoices/` is the list).
     */
    public static function check(string $id): string
    {
        if (preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/Di', $id) !== 1) {
            throw new InvalidArgumentException("[{$id}] is not a Facturisimo id: use the uuid from \$invoice->id, not the number of the invoice.");
        }

        return $id;
    }
}

<?php

declare(strict_types=1);

namespace Facturisimo\Tests\Support;

use RuntimeException;

/**
 * The files copied from Facturisimo: the OpenAPI document and the examples of the documentation.
 */
final class Contract
{
    public const INVOICE_ID = '0193f2a0-5c1e-7b3d-8a42-000000000001';

    public const PAYMENT_ID = '0193f2a0-5c1e-7b3d-8a42-000000000008';

    public static function read(string $file): string
    {
        $contents = file_get_contents(dirname(__DIR__).'/Fixtures/contract/'.$file);

        return $contents === false ? throw new RuntimeException("Missing fixture [{$file}].") : $contents;
    }

    /**
     * @return array<string, mixed>
     */
    public static function json(string $file): array
    {
        /** @var array<string, mixed> */
        return json_decode(self::read($file), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * A page with one item, from the example answer of that item (or of a list of them).
     *
     * @return array<string, mixed>
     */
    public static function page(string $file, ?string $nextCursor = null): array
    {
        /** @var array<array-key, mixed> $data */
        $data = self::json($file)['data'];

        return [
            'data' => array_is_list($data) ? $data : [$data],
            'links' => [],
            'meta' => ['path' => null, 'per_page' => 1, 'next_cursor' => $nextCursor, 'prev_cursor' => null],
        ];
    }
}

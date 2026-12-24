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
     * A page with one item, from the example answer of that item.
     *
     * @return array<string, mixed>
     */
    public static function page(string $file, int $page = 1, int $lastPage = 1): array
    {
        return [
            'data' => [self::json($file)['data']],
            'links' => [],
            'meta' => ['current_page' => $page, 'last_page' => $lastPage, 'per_page' => 1, 'total' => $lastPage],
        ];
    }
}

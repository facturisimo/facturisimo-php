<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use Psr\Http\Message\ResponseInterface;

/**
 * A downloaded file (PDF, XML, ZIP).
 */
final class Document
{
    /**
     * @param  string  $contents  The bytes of the file.
     * @param  string  $filename  Suggested by Facturisimo; without folders or control characters.
     */
    public function __construct(
        public readonly string $contents,
        public readonly string $filename,
        public readonly string $contentType,
    ) {}

    /**
     * @internal
     */
    public static function fromResponse(ResponseInterface $response, string $fallbackFilename): self
    {
        return new self(
            (string) $response->getBody(),
            self::filename($response->getHeaderLine('Content-Disposition')) ?? $fallbackFilename,
            $response->getHeaderLine('Content-Type'),
        );
    }

    private static function filename(string $disposition): ?string
    {
        $name = match (true) {
            preg_match("/filename\*=utf-8''([^;]+)/i", $disposition, $match) === 1 => rawurldecode($match[1]),
            preg_match('/filename="((?:[^"\\\\]|\\\\.)*)"/i', $disposition, $match) === 1 => stripslashes($match[1]),
            preg_match('/filename=([^;"\s]+)/i', $disposition, $match) === 1 => $match[1],
            default => '',
        };

        $name = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]+/', '-', $name), " .\t");

        return $name === '' ? null : $name;
    }
}

<?php

declare(strict_types=1);

namespace Facturisimo\Internal;

use DateTimeImmutable;
use Exception;
use Facturisimo\Exception\UnexpectedResponseException;
use JsonException;
use Psr\Http\Message\ResponseInterface;

/**
 * Typed reading of a JSON object. Unknown fields are ignored; a missing field reads as null.
 *
 * @internal
 */
final class Data
{
    /**
     * @param  array<array-key, mixed>  $values
     */
    public function __construct(public readonly array $values, private readonly string $path = '') {}

    public static function fromResponse(ResponseInterface $response): self
    {
        return self::fromJson((string) $response->getBody());
    }

    public static function fromJson(string $json): self
    {
        try {
            $values = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedResponseException('The answer is not valid JSON.', 0, $exception);
        }

        return new self(is_array($values) ? $values : throw new UnexpectedResponseException('The answer is not a JSON object.'));
    }

    public function string(string $key): string
    {
        return $this->nullableString($key) ?? throw $this->unexpected($key);
    }

    public function nullableString(string $key): ?string
    {
        $value = $this->values[$key] ?? null;

        return $value === null || is_string($value) ? $value : throw $this->unexpected($key);
    }

    public function int(string $key): int
    {
        $value = $this->values[$key] ?? null;

        return is_int($value) ? $value : throw $this->unexpected($key);
    }

    public function bool(string $key): bool
    {
        return $this->nullableBool($key) ?? throw $this->unexpected($key);
    }

    public function nullableBool(string $key): ?bool
    {
        $value = $this->values[$key] ?? null;

        return $value === null || is_bool($value) ? $value : throw $this->unexpected($key);
    }

    public function dateTime(string $key): DateTimeImmutable
    {
        return $this->nullableDateTime($key) ?? throw $this->unexpected($key);
    }

    public function nullableDateTime(string $key): ?DateTimeImmutable
    {
        $value = $this->nullableString($key);

        try {
            return $value === null ? null : new DateTimeImmutable($value);
        } catch (Exception) {
            throw $this->unexpected($key);
        }
    }

    public function has(string $key): bool
    {
        return isset($this->values[$key]);
    }

    public function object(string $key): self
    {
        $value = $this->values[$key] ?? null;

        return is_array($value) ? new self($value, $this->path.$key.'.') : throw $this->unexpected($key);
    }

    /**
     * @return list<self>
     */
    public function objects(string $key): array
    {
        $list = $this->object($key);

        return array_map(static fn (int|string $index): self => $list->object((string) $index), array_keys($list->values));
    }

    /**
     * An absent list is empty.
     *
     * @return list<string>
     */
    public function strings(string $key): array
    {
        $value = $this->values[$key] ?? [];

        return is_array($value) ? array_values(array_filter($value, is_string(...))) : throw $this->unexpected($key);
    }

    private function unexpected(string $key): UnexpectedResponseException
    {
        return new UnexpectedResponseException("The field [{$this->path}{$key}] of the answer is missing or has another type than expected.");
    }
}

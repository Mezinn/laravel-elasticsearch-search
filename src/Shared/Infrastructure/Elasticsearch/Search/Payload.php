<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

/**
 * Typed, fail-fast access to a decoded JSON object, such as an Elasticsearch response.
 */
final readonly class Payload
{
    /**
     * @param array<array-key, mixed> $data
     */
    private function __construct(private array $data) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function of(array $data): self
    {
        return new self($data);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data) && $this->data[$key] !== null;
    }

    public function string(string $key): string
    {
        $value = $this->value($key);

        return is_string($value) || is_int($value) ? (string) $value : throw UnexpectedPayload::type($key, 'string', $value);
    }

    public function nullableString(string $key): ?string
    {
        return $this->has($key) ? $this->string($key) : null;
    }

    public function int(string $key): int
    {
        $value = $this->value($key);

        return is_int($value) ? $value : throw UnexpectedPayload::type($key, 'int', $value);
    }

    public function float(string $key): float
    {
        $value = $this->value($key);

        return is_float($value) || is_int($value) ? (float) $value : throw UnexpectedPayload::type($key, 'float', $value);
    }

    public function nullableFloat(string $key): ?float
    {
        return $this->has($key) ? $this->float($key) : null;
    }

    public function bool(string $key): bool
    {
        $value = $this->value($key);

        return is_bool($value) ? $value : throw UnexpectedPayload::type($key, 'bool', $value);
    }

    public function object(string $key): self
    {
        $value = $this->value($key);

        return is_array($value) ? new self($value) : throw UnexpectedPayload::type($key, 'object', $value);
    }

    /**
     * @return list<self>
     */
    public function objects(string $key): array
    {
        $value = $this->value($key);

        if (! is_array($value)) {
            throw UnexpectedPayload::type($key, 'list of objects', $value);
        }

        return array_values(array_map(
            static fn (mixed $item): self => is_array($item) ? new self($item) : throw UnexpectedPayload::type($key, 'list of objects', $item),
            $value,
        ));
    }

    /**
     * @return list<string>
     */
    public function strings(string $key): array
    {
        $value = $this->value($key);

        if (! is_array($value)) {
            throw UnexpectedPayload::type($key, 'list of strings', $value);
        }

        return array_values(array_map(
            static fn (mixed $item): string => is_string($item) ? $item : throw UnexpectedPayload::type($key, 'list of strings', $item),
            $value,
        ));
    }

    /**
     * The elements of a payload that is itself a JSON array of objects.
     *
     * @return list<self>
     */
    public function items(): array
    {
        return array_values(array_map(
            static fn (mixed $item): self => is_array($item) ? new self($item) : throw UnexpectedPayload::type('[]', 'list of objects', $item),
            $this->data,
        ));
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map('strval', array_keys($this->data));
    }

    private function value(string $key): mixed
    {
        if (! array_key_exists($key, $this->data)) {
            throw UnexpectedPayload::missing($key);
        }

        return $this->data[$key];
    }
}

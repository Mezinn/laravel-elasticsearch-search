<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Laravel;

use Illuminate\Contracts\Config\Repository;
use UnexpectedValueException;

/**
 * Typed reads from the configuration, failing at boot instead of deep inside a request.
 */
final readonly class SearchConfig
{
    public function __construct(private Repository $config) {}

    public function string(string $key): string
    {
        $value = $this->config->get($key);

        return is_string($value) ? $value : throw self::invalid($key, 'a string');
    }

    public function int(string $key): int
    {
        $value = $this->config->get($key);

        return is_int($value) ? $value : throw self::invalid($key, 'an integer');
    }

    /**
     * @return list<string>
     */
    public function stringList(string $key): array
    {
        $value = $this->config->get($key);

        if (! is_array($value)) {
            throw self::invalid($key, 'a list of strings');
        }

        return array_values(array_map(
            static fn (mixed $item): string => is_string($item) ? $item : throw self::invalid($key, 'a list of strings'),
            $value,
        ));
    }

    /**
     * @return array<string, list<string>>
     */
    public function stringListMap(string $key): array
    {
        $value = $this->config->get($key);

        if (! is_array($value)) {
            throw self::invalid($key, 'a map of string lists');
        }

        $map = [];
        foreach (array_keys($value) as $name) {
            $map[(string) $name] = $this->stringList("{$key}.{$name}");
        }

        return $map;
    }

    private static function invalid(string $key, string $expected): UnexpectedValueException
    {
        return new UnexpectedValueException(sprintf('Config "%s" must be %s.', $key, $expected));
    }
}

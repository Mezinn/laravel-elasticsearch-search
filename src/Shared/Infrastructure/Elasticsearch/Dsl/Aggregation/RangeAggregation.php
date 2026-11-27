<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;

final readonly class RangeAggregation implements Node
{
    /**
     * @param list<array{int|float|null, int|float|null}> $ranges [from, to) pairs, null for an open end
     */
    public function __construct(
        private string $field,
        private array $ranges,
    ) {}

    public static function key(int|float|null $from, int|float|null $to): string
    {
        return ($from ?? '*').'-'.($to ?? '*');
    }

    public function toArray(): array
    {
        return ['range' => [
            'field' => $this->field,
            'ranges' => array_map(static fn (array $range): array => array_filter([
                'key' => self::key($range[0], $range[1]),
                'from' => $range[0],
                'to' => $range[1],
            ], static fn (int|float|string|null $value): bool => $value !== null), $this->ranges),
        ]];
    }
}

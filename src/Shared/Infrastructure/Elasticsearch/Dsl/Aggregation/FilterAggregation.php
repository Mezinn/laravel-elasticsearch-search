<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;

final readonly class FilterAggregation implements Node
{
    /**
     * @param array<string, Node> $aggregations
     */
    public function __construct(
        private Node $filter,
        private array $aggregations,
    ) {}

    public function toArray(): array
    {
        return [
            'filter' => $this->filter->toArray(),
            'aggs' => array_map(static fn (Node $aggregation): array => $aggregation->toArray(), $this->aggregations),
        ];
    }
}

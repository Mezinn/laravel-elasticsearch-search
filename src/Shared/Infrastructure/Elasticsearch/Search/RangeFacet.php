<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation\RangeAggregation;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Range;

/**
 * Bucketed numeric facet. The selection is a free min/max pair, so a slider and the
 * bucket links can share it.
 */
final readonly class RangeFacet implements Facet
{
    /** @var list<array{int|float|null, int|float|null}> */
    private array $ranges;

    /**
     * @param list<int|float> $edges e.g. [25, 100] gives *–25, 25–100 and 100–*
     */
    public function __construct(
        private string $name,
        private string $field,
        array $edges,
        private ?float $min = null,
        private ?float $max = null,
    ) {
        $ranges = [];
        $lower = null;

        foreach ([...$edges, null] as $upper) {
            $ranges[] = [$lower, $upper];
            $lower = $upper;
        }

        $this->ranges = $ranges;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function aggregation(): Node
    {
        return new RangeAggregation($this->field, $this->ranges);
    }

    public function filter(): ?Node
    {
        if ($this->min === null && $this->max === null) {
            return null;
        }

        return new Range($this->field, gte: $this->min, lte: $this->max);
    }

    public function buckets(Payload $aggregation): array
    {
        return array_map(function (Payload $bucket): Bucket {
            $from = $bucket->nullableFloat('from');
            $to = $bucket->nullableFloat('to');

            return new Bucket(
                value: $bucket->string('key'),
                count: $bucket->int('doc_count'),
                selected: $from === $this->min && $to === $this->max,
                from: $from,
                to: $to,
            );
        }, $aggregation->objects('buckets'));
    }
}

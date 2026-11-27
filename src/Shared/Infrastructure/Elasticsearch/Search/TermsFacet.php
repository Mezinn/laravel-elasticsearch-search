<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation\TermsAggregation;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Terms;

/**
 * Multi-select keyword facet: values within the facet are OR-ed, facets are AND-ed with each other.
 */
final readonly class TermsFacet implements Facet
{
    /** @var list<string> */
    private array $selected;

    /**
     * @param list<string> $selected
     */
    public function __construct(
        private string $name,
        private string $field,
        private int $size = 20,
        array $selected = [],
    ) {
        $this->selected = array_values(array_unique($selected));
    }

    public function name(): string
    {
        return $this->name;
    }

    public function aggregation(): Node
    {
        return new TermsAggregation($this->field, $this->size);
    }

    public function filter(): ?Node
    {
        return $this->selected === [] ? null : new Terms($this->field, $this->selected);
    }

    public function buckets(Payload $aggregation): array
    {
        $buckets = array_map(fn (Payload $bucket): Bucket => new Bucket(
            value: $bucket->string('key'),
            count: $bucket->int('doc_count'),
            selected: in_array($bucket->string('key'), $this->selected, true),
        ), $aggregation->objects('buckets'));

        // A selected value can fall outside the top N, or drop to zero after other filters.
        // It still has to be listed, or the user can't unselect it.
        $listed = array_map(static fn (Bucket $bucket): string => $bucket->value, $buckets);
        foreach (array_diff($this->selected, $listed) as $missing) {
            $buckets[] = new Bucket($missing, 0, true);
        }

        return $buckets;
    }
}

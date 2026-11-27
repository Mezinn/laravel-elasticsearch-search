<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;

/**
 * An aggregation together with the filter it turns into once the user picks a value.
 * Having both in one place is what lets the request builder do disjunctive faceting.
 */
interface Facet
{
    public function name(): string;

    public function aggregation(): Node;

    /**
     * The filter for the current selection, or null when nothing is selected.
     */
    public function filter(): ?Node;

    /**
     * @return list<Bucket>
     */
    public function buckets(Payload $aggregation): array;
}

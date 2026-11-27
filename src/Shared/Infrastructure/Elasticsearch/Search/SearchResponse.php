<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

final readonly class SearchResponse
{
    /**
     * @param list<Hit> $hits
     * @param array<string, list<Bucket>> $facets
     */
    public function __construct(
        public array $hits,
        public int $total,
        public bool $totalIsExact,
        public array $facets,
        public int $tookMs,
    ) {}

    /**
     * @param array<array-key, mixed> $raw decoded _search response
     * @param array<string, Facet> $facets the facets the request was built with
     */
    public static function fromArray(array $raw, array $facets): self
    {
        $response = Payload::of($raw);
        $hits = $response->object('hits');
        $total = $hits->object('total');
        $aggregations = $facets === [] ? Payload::of([]) : $response->object('aggregations');

        $buckets = [];
        foreach ($facets as $name => $facet) {
            $aggregation = $aggregations->object($name);
            // Facets with other selections active come back wrapped in their filter aggregation.
            $buckets[$name] = $facet->buckets($aggregation->has($name) ? $aggregation->object($name) : $aggregation);
        }

        return new self(
            hits: array_map(static fn (Payload $hit): Hit => new Hit(
                id: $hit->string('_id'),
                score: $hit->nullableFloat('_score'),
                source: $hit->has('_source') ? $hit->object('_source') : Payload::of([]),
                highlight: $hit->has('highlight') ? self::highlight($hit->object('highlight')) : [],
            ), $hits->objects('hits')),
            total: $total->int('value'),
            totalIsExact: $total->string('relation') === 'eq',
            facets: $buckets,
            tookMs: $response->int('took'),
        );
    }

    /**
     * @return array<string, list<string>>
     */
    private static function highlight(Payload $highlight): array
    {
        $fields = [];

        foreach ($highlight->keys() as $field) {
            $fields[$field] = $highlight->strings($field);
        }

        return $fields;
    }
}

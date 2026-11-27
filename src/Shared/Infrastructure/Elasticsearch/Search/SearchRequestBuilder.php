<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation\FilterAggregation;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\BoolQuery;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\FunctionScore;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MatchAll;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\BoostMode;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\FieldModifier;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\ScoreFunction;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\ScoreMode;
use InvalidArgumentException;
use stdClass;

/**
 * Builds a _search request body.
 *
 * The interesting part is faceting. Facet selections don't go into the query: they go into
 * post_filter, and each facet's aggregation is wrapped in a filter aggregation carrying the
 * *other* facets' selections. That's disjunctive faceting: pick brand A and the brand facet
 * still lists B and C with real counts, while the colour facet only counts products of A.
 */
final class SearchRequestBuilder
{
    /** Elasticsearch's default index.max_result_window; deeper paging needs search_after. */
    public const int MAX_RESULT_WINDOW = 10_000;

    private Node $query;

    /** @var list<Node> */
    private array $filters = [];

    /** @var array<string, Facet> */
    private array $facets = [];

    /** @var list<ScoreFunction> */
    private array $boosts = [];

    /** @var list<array<string, array{order: string}>> */
    private array $sort = [];

    private int $from = 0;

    private int $size = 20;

    /** @var list<string> */
    private array $highlight = [];

    /** @var list<string>|null */
    private ?array $source = null;

    public function __construct()
    {
        $this->query = new MatchAll;
    }

    public function query(Node $query): self
    {
        $this->query = $query;

        return $this;
    }

    /**
     * Hard filters narrow the hits and every facet count.
     */
    public function filter(Node ...$filters): self
    {
        array_push($this->filters, ...array_values($filters));

        return $this;
    }

    public function facet(Facet $facet): self
    {
        $this->facets[$facet->name()] = $facet;

        return $this;
    }

    /**
     * Boosts add up on top of a 1.0 baseline, and the sum multiplies the text score. A weight
     * of 0.5 means "up to 50% more", and a document no boost applies to keeps its score
     * instead of collapsing to zero, as it would with a plain multiply.
     */
    public function boostWhere(Node $filter, float $weight): self
    {
        $this->boosts[] = ScoreFunction::weight($weight, $filter);

        return $this;
    }

    public function boostByField(string $field, float $weight, FieldModifier $modifier): self
    {
        $this->boosts[] = ScoreFunction::fieldValueFactor($field, $weight, $modifier);

        return $this;
    }

    public function sortBy(string $field, SortOrder $order): self
    {
        $this->sort[] = [$field => ['order' => $order->value]];

        return $this;
    }

    public function page(int $number, int $size): self
    {
        if ($number < 1 || $size < 1) {
            throw new InvalidArgumentException('Page number and size must be positive.');
        }

        if ($number * $size > self::MAX_RESULT_WINDOW) {
            throw new InvalidArgumentException(sprintf('Page %d of size %d goes past the result window of %d.', $number, $size, self::MAX_RESULT_WINDOW));
        }

        $this->from = ($number - 1) * $size;
        $this->size = $size;

        return $this;
    }

    public function highlight(string ...$fields): self
    {
        array_push($this->highlight, ...array_values($fields));

        return $this;
    }

    /**
     * @param list<string> $fields
     */
    public function source(array $fields): self
    {
        $this->source = $fields;

        return $this;
    }

    /**
     * @return array<string, Facet>
     */
    public function facets(): array
    {
        return $this->facets;
    }

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $body = [
            'query' => $this->buildQuery()->toArray(),
            'from' => $this->from,
            'size' => $this->size,
            // Counting every match of a broad query is expensive; stop at the result window.
            'track_total_hits' => self::MAX_RESULT_WINDOW,
        ];

        $selections = $this->selections();

        if ($selections !== []) {
            $body['post_filter'] = self::allOf($selections)->toArray();
        }

        if ($this->facets !== []) {
            $body['aggs'] = $this->buildAggregations($selections);
        }

        if ($this->sort !== []) {
            $body['sort'] = $this->sort;
        }

        if ($this->source !== null) {
            $body['_source'] = $this->source;
        }

        if ($this->highlight !== []) {
            $body['highlight'] = [
                'encoder' => 'html',
                'pre_tags' => ['<mark>'],
                'post_tags' => ['</mark>'],
                'number_of_fragments' => 0,
                'fields' => array_fill_keys($this->highlight, new stdClass),
            ];
        }

        return $body;
    }

    private function buildQuery(): Node
    {
        $query = $this->filters === [] ? $this->query : new BoolQuery(must: [$this->query], filter: $this->filters);

        if ($this->boosts === []) {
            return $query;
        }

        return new FunctionScore(
            query: $query,
            functions: [ScoreFunction::weight(1.0), ...$this->boosts],
            scoreMode: ScoreMode::Sum,
            boostMode: BoostMode::Multiply,
        );
    }

    /**
     * @param array<string, Node> $selections
     * @return array<string, array<string, mixed>>
     */
    private function buildAggregations(array $selections): array
    {
        $aggregations = [];

        foreach ($this->facets as $name => $facet) {
            $others = array_diff_key($selections, [$name => true]);

            $aggregations[$name] = $others === []
                ? $facet->aggregation()->toArray()
                : (new FilterAggregation(self::allOf($others), [$name => $facet->aggregation()]))->toArray();
        }

        return $aggregations;
    }

    /**
     * @return array<string, Node>
     */
    private function selections(): array
    {
        $selections = [];

        foreach ($this->facets as $name => $facet) {
            $filter = $facet->filter();

            if ($filter !== null) {
                $selections[$name] = $filter;
            }
        }

        return $selections;
    }

    /**
     * @param non-empty-array<string, Node> $filters
     */
    private static function allOf(array $filters): Node
    {
        return count($filters) === 1 ? reset($filters) : new BoolQuery(filter: array_values($filters));
    }
}

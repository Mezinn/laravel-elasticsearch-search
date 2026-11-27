<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use stdClass;

final readonly class BoolQuery implements Node
{
    /**
     * @param list<Node> $must
     * @param list<Node> $should
     * @param list<Node> $filter filter context: not scored, and cacheable by Elasticsearch
     * @param list<Node> $mustNot
     */
    public function __construct(
        private array $must = [],
        private array $should = [],
        private array $filter = [],
        private array $mustNot = [],
        private ?int $minimumShouldMatch = null,
    ) {}

    public function toArray(): array
    {
        $clauses = array_filter([
            'must' => self::render($this->must),
            'should' => self::render($this->should),
            'filter' => self::render($this->filter),
            'must_not' => self::render($this->mustNot),
        ], static fn (array $nodes): bool => $nodes !== []);

        if ($this->minimumShouldMatch !== null) {
            $clauses['minimum_should_match'] = $this->minimumShouldMatch;
        }

        return ['bool' => $clauses === [] ? new stdClass : $clauses];
    }

    /**
     * @param list<Node> $nodes
     * @return list<array<string, mixed>>
     */
    private static function render(array $nodes): array
    {
        return array_map(static fn (Node $node): array => $node->toArray(), $nodes);
    }
}

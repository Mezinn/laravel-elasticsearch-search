<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\BoostMode;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\ScoreFunction;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\ScoreMode;

final readonly class FunctionScore implements Node
{
    /**
     * @param non-empty-list<ScoreFunction> $functions
     */
    public function __construct(
        private Node $query,
        private array $functions,
        private ScoreMode $scoreMode,
        private BoostMode $boostMode,
    ) {}

    public function toArray(): array
    {
        return ['function_score' => [
            'query' => $this->query->toArray(),
            'functions' => array_map(static fn (ScoreFunction $f): array => $f->toArray(), $this->functions),
            'score_mode' => $this->scoreMode->value,
            'boost_mode' => $this->boostMode->value,
        ]];
    }
}

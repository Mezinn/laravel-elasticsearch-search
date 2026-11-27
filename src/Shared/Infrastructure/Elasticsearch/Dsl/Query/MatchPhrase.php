<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;

final readonly class MatchPhrase implements Node
{
    public function __construct(
        private string $field,
        private string $text,
        private int $slop = 0,
        private ?float $boost = null,
    ) {}

    public function toArray(): array
    {
        return ['match_phrase' => [$this->field => array_filter([
            'query' => $this->text,
            'slop' => $this->slop === 0 ? null : $this->slop,
            'boost' => $this->boost,
        ], static fn (mixed $value): bool => $value !== null)]];
    }
}

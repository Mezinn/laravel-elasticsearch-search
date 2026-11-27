<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;

final readonly class TermsAggregation implements Node
{
    public function __construct(
        private string $field,
        private int $size = 10,
    ) {}

    public function toArray(): array
    {
        return ['terms' => ['field' => $this->field, 'size' => $this->size]];
    }
}

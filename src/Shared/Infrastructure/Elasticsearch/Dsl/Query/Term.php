<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;

final readonly class Term implements Node
{
    public function __construct(
        private string $field,
        private string|int|float|bool $value,
        private ?float $boost = null,
    ) {}

    public function toArray(): array
    {
        if ($this->boost === null) {
            return ['term' => [$this->field => $this->value]];
        }

        return ['term' => [$this->field => ['value' => $this->value, 'boost' => $this->boost]]];
    }
}

<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use InvalidArgumentException;

final readonly class Range implements Node
{
    /** @var non-empty-array<'gte'|'gt'|'lte'|'lt', int|float|string> */
    private array $bounds;

    public function __construct(
        private string $field,
        int|float|string|null $gte = null,
        int|float|string|null $gt = null,
        int|float|string|null $lte = null,
        int|float|string|null $lt = null,
    ) {
        $bounds = array_filter(
            ['gte' => $gte, 'gt' => $gt, 'lte' => $lte, 'lt' => $lt],
            static fn (int|float|string|null $bound): bool => $bound !== null,
        );

        if ($bounds === []) {
            throw new InvalidArgumentException(sprintf('A range query on "%s" needs at least one bound.', $field));
        }

        $this->bounds = $bounds;
    }

    public function toArray(): array
    {
        return ['range' => [$this->field => $this->bounds]];
    }
}

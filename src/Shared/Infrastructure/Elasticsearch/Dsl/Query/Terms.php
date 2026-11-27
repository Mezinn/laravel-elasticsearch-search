<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use InvalidArgumentException;

final readonly class Terms implements Node
{
    /** @var non-empty-list<string|int|float|bool> */
    private array $values;

    /**
     * @param list<string|int|float|bool> $values
     */
    public function __construct(
        private string $field,
        array $values,
    ) {
        if ($values === []) {
            // An empty terms query matches nothing, which is never what "filter by no brands" means.
            throw new InvalidArgumentException(sprintf('A terms query on "%s" needs at least one value.', $field));
        }

        $this->values = $values;
    }

    public function toArray(): array
    {
        return ['terms' => [$this->field => $this->values]];
    }
}

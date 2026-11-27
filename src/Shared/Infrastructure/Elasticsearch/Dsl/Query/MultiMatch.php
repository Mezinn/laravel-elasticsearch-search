<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;

final readonly class MultiMatch implements Node
{
    /**
     * @param non-empty-list<string> $fields "field^boost" notation is allowed
     */
    public function __construct(
        private string $text,
        private array $fields,
        private ?MultiMatchType $type = null,
        private ?Operator $operator = null,
        private ?Fuzziness $fuzziness = null,
        private ?float $boost = null,
        private ?string $name = null,
    ) {}

    public function toArray(): array
    {
        return ['multi_match' => array_filter([
            'query' => $this->text,
            'fields' => $this->fields,
            'type' => $this->type?->value,
            'operator' => $this->operator?->value,
            ...($this->fuzziness?->toArray() ?? []),
            'boost' => $this->boost,
            '_name' => $this->name,
        ], static fn (mixed $value): bool => $value !== null)];
    }
}

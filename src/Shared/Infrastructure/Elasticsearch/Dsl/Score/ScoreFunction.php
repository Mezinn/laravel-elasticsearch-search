<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Score;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;

final readonly class ScoreFunction implements Node
{
    /**
     * @param array<string, mixed> $function
     */
    private function __construct(
        private array $function,
        private float $weight,
        private ?Node $filter,
    ) {}

    /**
     * A constant weight, optionally only for documents matching $filter.
     */
    public static function weight(float $weight, ?Node $filter = null): self
    {
        return new self([], $weight, $filter);
    }

    public static function fieldValueFactor(string $field, float $weight, FieldModifier $modifier, float $factor = 1.0, float $missing = 0.0): self
    {
        return new self(
            ['field_value_factor' => ['field' => $field, 'modifier' => $modifier->value, 'factor' => $factor, 'missing' => $missing]],
            $weight,
            null,
        );
    }

    public function toArray(): array
    {
        $function = $this->function;

        if ($this->filter !== null) {
            $function['filter'] = $this->filter->toArray();
        }

        $function['weight'] = $this->weight;

        return $function;
    }
}

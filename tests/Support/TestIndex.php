<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Shared\Infrastructure\Elasticsearch\Index\IndexDefinition;

final readonly class TestIndex implements IndexDefinition
{
    public function __construct(private string $prefix) {}

    public function alias(): string
    {
        return $this->prefix.'things';
    }

    public function settings(): array
    {
        return ['number_of_shards' => 1, 'number_of_replicas' => 0];
    }

    public function mappings(): array
    {
        return ['dynamic' => 'strict', 'properties' => ['name' => ['type' => 'keyword']]];
    }

    public function replicas(): int
    {
        return 0;
    }
}

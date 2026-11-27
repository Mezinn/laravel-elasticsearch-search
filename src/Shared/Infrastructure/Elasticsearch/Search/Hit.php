<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

final readonly class Hit
{
    /**
     * @param array<string, list<string>> $highlight field => fragments
     */
    public function __construct(
        public string $id,
        public ?float $score,
        public Payload $source,
        public array $highlight,
    ) {}

    public function highlighted(string $field): ?string
    {
        return $this->highlight[$field][0] ?? null;
    }
}

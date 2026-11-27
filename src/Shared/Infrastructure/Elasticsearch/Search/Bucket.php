<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

final readonly class Bucket
{
    public function __construct(
        public string $value,
        public int $count,
        public bool $selected,
        public ?float $from = null,
        public ?float $to = null,
    ) {}
}

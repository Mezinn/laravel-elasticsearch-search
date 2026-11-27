<?php

declare(strict_types=1);

namespace App\Search\Domain\Index;

final readonly class RebuildReport
{
    /**
     * @param list<string> $previous versions the index served before the swap
     * @param list<string> $deleted old versions removed afterwards
     * @param int $stale documents skipped because a newer copy was already indexed
     */
    public function __construct(
        public string $version,
        public array $previous,
        public array $deleted,
        public int $documents,
        public int $stale,
        public float $seconds,
    ) {}
}

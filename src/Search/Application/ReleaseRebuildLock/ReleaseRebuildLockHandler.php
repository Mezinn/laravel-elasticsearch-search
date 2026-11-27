<?php

declare(strict_types=1);

namespace App\Search\Application\ReleaseRebuildLock;

use App\Search\Domain\Index\SearchIndex;

final readonly class ReleaseRebuildLockHandler
{
    public function __construct(private SearchIndex $index) {}

    public function __invoke(ReleaseRebuildLock $command): void
    {
        $this->index->releaseRebuildLock();
    }
}

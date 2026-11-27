<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Search\Application\SyncProducts\SyncScheduler;

final class SpySyncScheduler implements SyncScheduler
{
    /** @var list<list<int>> */
    public array $scheduled = [];

    public function schedule(array $productIds): void
    {
        $this->scheduled[] = $productIds;
    }
}

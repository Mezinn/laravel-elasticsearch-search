<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Queue;

use App\Search\Application\SyncProducts\SyncScheduler;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class QueueSyncScheduler implements SyncScheduler
{
    public function __construct(private Dispatcher $bus) {}

    public function schedule(array $productIds): void
    {
        $this->bus->dispatch(new SyncProductsJob($productIds));
    }
}

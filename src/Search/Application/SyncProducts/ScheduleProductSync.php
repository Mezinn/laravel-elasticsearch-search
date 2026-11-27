<?php

declare(strict_types=1);

namespace App\Search\Application\SyncProducts;

use App\Catalog\Domain\Event\ProductChanged;
use App\Catalog\Domain\Event\ProductRemoved;

/**
 * Keeps a product's document in line with the catalogue after it changes or disappears.
 */
final readonly class ScheduleProductSync
{
    public function __construct(private SyncScheduler $scheduler) {}

    public function __invoke(ProductChanged|ProductRemoved $event): void
    {
        $this->scheduler->schedule([$event->productId]);
    }
}

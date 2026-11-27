<?php

declare(strict_types=1);

namespace App\Search\Application\SyncProducts;

interface SyncScheduler
{
    /**
     * Arranges for SyncProducts to run for these products, asynchronously.
     *
     * @param non-empty-list<int> $productIds
     */
    public function schedule(array $productIds): void;
}

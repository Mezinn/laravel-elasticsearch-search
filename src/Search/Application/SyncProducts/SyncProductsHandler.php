<?php

declare(strict_types=1);

namespace App\Search\Application\SyncProducts;

use App\Search\Domain\Index\SearchIndex;

/**
 * Carries ids, not data: the index re-reads the catalogue, so retries and out-of-order
 * runs are harmless and whichever run comes last writes the latest state.
 */
final readonly class SyncProductsHandler
{
    public function __construct(private SearchIndex $index) {}

    public function __invoke(SyncProducts $command): void
    {
        $this->index->sync($command->productIds);
    }
}

<?php

declare(strict_types=1);

namespace App\Search\Application\SyncProducts;

use App\Catalog\Domain\Event\BrandRenamed;

/**
 * Brand names are copied into every product document, so a rename re-syncs the brand's
 * products, in chunks small enough for several workers to share a big brand.
 */
final readonly class ScheduleBrandResync
{
    private const int CHUNK_SIZE = 1000;

    public function __construct(
        private CatalogProductIds $products,
        private SyncScheduler $scheduler,
    ) {}

    public function __invoke(BrandRenamed $event): void
    {
        foreach ($this->products->ofBrand($event->brandId, self::CHUNK_SIZE) as $productIds) {
            $this->scheduler->schedule($productIds);
        }
    }
}

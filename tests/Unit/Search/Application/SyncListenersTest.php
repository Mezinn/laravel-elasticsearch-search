<?php

declare(strict_types=1);

use App\Catalog\Domain\Event\BrandRenamed;
use App\Catalog\Domain\Event\ProductChanged;
use App\Catalog\Domain\Event\ProductRemoved;
use App\Search\Application\SyncProducts\CatalogProductIds;
use App\Search\Application\SyncProducts\ScheduleBrandResync;
use App\Search\Application\SyncProducts\ScheduleProductSync;
use Tests\Support\SpySyncScheduler;

it('schedules a sync for a changed or removed product', function (): void {
    $scheduler = new SpySyncScheduler;
    $listener = new ScheduleProductSync($scheduler);

    $listener(new ProductChanged(7));
    $listener(new ProductRemoved(8));

    expect($scheduler->scheduled)->toBe([[7], [8]]);
});

it('schedules a re-sync of every product of a renamed brand, chunk by chunk', function (): void {
    $catalog = new class implements CatalogProductIds
    {
        public function ofBrand(int $brandId, int $chunkSize): iterable
        {
            yield [1, 2];
            yield [3];
        }
    };
    $scheduler = new SpySyncScheduler;

    (new ScheduleBrandResync($catalog, $scheduler))(new BrandRenamed(3, 'Altura Outdoor'));

    expect($scheduler->scheduled)->toBe([[1, 2], [3]]);
});

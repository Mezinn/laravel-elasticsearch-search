<?php

declare(strict_types=1);

use App\Catalog\Application\RenameBrand\RenameBrand;
use App\Catalog\Application\RenameBrand\RenameBrandHandler;
use App\Catalog\Domain\Brand\BrandNotFound;
use App\Catalog\Domain\Event\BrandRenamed;
use Tests\Support\CatalogMother;
use Tests\Support\InMemoryBrandRepository;
use Tests\Support\SpyEventBus;

it('renames a brand and publishes the rename', function (): void {
    $brands = new InMemoryBrandRepository(CatalogMother::brand(id: 3, slug: 'altura', name: 'Altura'));
    $events = new SpyEventBus;

    (new RenameBrandHandler($brands, $events))(new RenameBrand('altura', 'Altura Outdoor'));

    expect($brands->brands['altura']->name())->toBe('Altura Outdoor')
        ->and($events->published)->toEqual([new BrandRenamed(3, 'Altura Outdoor')]);
});

it('fails for an unknown brand', function (): void {
    (new RenameBrandHandler(new InMemoryBrandRepository, new SpyEventBus))(new RenameBrand('nobody', 'X'));
})->throws(BrandNotFound::class);

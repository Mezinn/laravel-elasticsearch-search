<?php

declare(strict_types=1);

use App\Catalog\Domain\Event\BrandRenamed;
use App\Shared\Domain\InvalidValue;
use Tests\Support\CatalogMother;

it('records a rename and keeps the slug', function (): void {
    $brand = CatalogMother::brand(id: 3, slug: 'altura', name: 'Altura');

    $brand->rename('  Altura Outdoor ');

    expect($brand->name())->toBe('Altura Outdoor')
        ->and($brand->slug()->value())->toBe('altura')
        ->and($brand->pullEvents())->toEqual([new BrandRenamed(3, 'Altura Outdoor')]);
});

it('ignores a rename to the same name', function (): void {
    $brand = CatalogMother::brand(name: 'Altura');

    $brand->rename('Altura');

    expect($brand->pullEvents())->toBe([]);
});

it('rejects an empty name', function (): void {
    CatalogMother::brand()->rename('   ');
})->throws(InvalidValue::class);

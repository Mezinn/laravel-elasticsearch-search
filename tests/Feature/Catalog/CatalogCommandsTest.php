<?php

declare(strict_types=1);

use App\Catalog\Domain\Event\BrandRenamed;
use App\Catalog\Domain\Event\ProductChanged;
use App\Catalog\Domain\Event\ProductRemoved;
use App\Catalog\Infrastructure\Persistence\BrandRecord;
use App\Catalog\Infrastructure\Persistence\ProductRecord;
use Illuminate\Support\Facades\Event;
use Tests\Support\CatalogFixtures;

beforeEach(function (): void {
    $this->records = CatalogFixtures::seed();
    Event::fake([ProductChanged::class, ProductRemoved::class, BrandRenamed::class]);
});

it('changes a price', function (): void {
    $id = $this->records['sofa']->id;

    $this->artisan('catalog:product:price', ['id' => $id, 'price' => '999.00'])->assertSuccessful();

    expect(ProductRecord::query()->findOrFail($id)->price_cents)->toBe(99900);
    Event::assertDispatched(ProductChanged::class, fn (ProductChanged $e): bool => $e->productId === $id);
});

it('changes stock', function (): void {
    $id = $this->records['sofa']->id;

    $this->artisan('catalog:product:stock', ['id' => $id, 'units' => '0'])->assertSuccessful();

    expect(ProductRecord::query()->findOrFail($id)->stock)->toBe(0);
    Event::assertDispatched(ProductChanged::class);
});

it('removes a product', function (): void {
    $id = $this->records['echo']->id;

    $this->artisan('catalog:product:remove', ['id' => $id])->assertSuccessful();

    expect(ProductRecord::query()->find($id))->toBeNull();
    Event::assertDispatched(ProductRemoved::class);
});

it('renames a brand', function (): void {
    $this->artisan('catalog:brand:rename', ['slug' => 'altura', 'name' => 'Altura Outdoor'])->assertSuccessful();

    expect(BrandRecord::query()->where('slug', 'altura')->value('name'))->toBe('Altura Outdoor');
    Event::assertDispatched(BrandRenamed::class);
});

it('reports bad input instead of crashing', function (string $command, array $arguments): void {
    $this->artisan($command, $arguments)->assertFailed();

    Event::assertNothingDispatched();
})->with([
    'unknown product' => ['catalog:product:price', ['id' => '999999', 'price' => '10']],
    'negative price' => ['catalog:product:price', ['id' => '1', 'price' => '-5']],
    'not a number' => ['catalog:product:stock', ['id' => '1', 'units' => 'many']],
    'unknown brand' => ['catalog:brand:rename', ['slug' => 'nobody', 'name' => 'X']],
]);

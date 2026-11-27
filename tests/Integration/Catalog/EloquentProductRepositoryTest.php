<?php

declare(strict_types=1);

use App\Catalog\Domain\Product\ProductId;
use App\Catalog\Domain\Product\ProductNotFound;
use App\Catalog\Domain\Product\ProductRepository;
use App\Catalog\Domain\Product\Stock;
use App\Catalog\Infrastructure\Persistence\ProductRecord;
use App\Shared\Domain\Locale;
use App\Shared\Domain\Money;
use Tests\Support\CatalogFixtures;

beforeEach(function (): void {
    $this->records = CatalogFixtures::seed();
    $this->repository = app(ProductRepository::class);
});

it('loads a product with all its values', function (): void {
    $product = $this->repository->get(ProductId::fromInt($this->records['kestrel']->id));

    expect($product->sku()->value())->toBe('KES-0000001')
        ->and($product->name()->in(Locale::German))->toBe('Kestrel Audio Aero Kabellose Kopfhörer, Schwarz')
        ->and($product->price()->cents())->toBe(9999)
        ->and($product->stock()->units())->toBe(10)
        ->and($product->specs()->color()->value())->toBe('black')
        ->and($product->rating()->average())->toBe(4.2);
});

it('persists price and stock changes and bumps updated_at', function (): void {
    $record = $this->records['kestrel'];
    $before = $record->updated_at;
    $product = $this->repository->get(ProductId::fromInt($record->id));

    $this->travel(1)->seconds();
    $product->changePrice(Money::fromCents(7999));
    $product->changeStock(Stock::of(0));
    $this->repository->save($product);

    $record->refresh();
    expect($record->price_cents)->toBe(7999)
        ->and($record->stock)->toBe(0)
        ->and($record->updated_at?->greaterThan($before))->toBeTrue();
});

it('removes a product', function (): void {
    $id = ProductId::fromInt($this->records['echo']->id);

    $this->repository->remove($this->repository->get($id));

    expect(ProductRecord::query()->find($id->value()))->toBeNull();
});

it('fails loudly for an unknown id', function (): void {
    $this->repository->get(ProductId::fromInt(999_999));
})->throws(ProductNotFound::class);

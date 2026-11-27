<?php

declare(strict_types=1);

use App\Catalog\Domain\Event\ProductChanged;
use App\Catalog\Domain\Event\ProductRemoved;
use App\Catalog\Domain\Product\Stock;
use App\Shared\Domain\Money;
use Tests\Support\CatalogMother;

it('records a change when the price changes', function (): void {
    $product = CatalogMother::product(id: 7, priceCents: 9999);

    $product->changePrice(Money::fromCents(7999));

    expect($product->price()->cents())->toBe(7999)
        ->and($product->pullEvents())->toEqual([new ProductChanged(7)]);
});

it('records a change when the stock changes', function (): void {
    $product = CatalogMother::product(id: 7, stock: 10);

    $product->changeStock(Stock::of(0));

    expect($product->stock()->isAvailable())->toBeFalse()
        ->and($product->pullEvents())->toEqual([new ProductChanged(7)]);
});

it('records nothing when a value does not actually change', function (): void {
    $product = CatalogMother::product(priceCents: 9999, stock: 10);

    $product->changePrice(Money::fromCents(9999));
    $product->changeStock(Stock::of(10));

    expect($product->pullEvents())->toBe([]);
});

it('records its removal', function (): void {
    $product = CatalogMother::product(id: 7);

    $product->remove();

    expect($product->pullEvents())->toEqual([new ProductRemoved(7)]);
});

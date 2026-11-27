<?php

declare(strict_types=1);

use App\Catalog\Application\ChangeProductPrice\ChangeProductPrice;
use App\Catalog\Application\ChangeProductPrice\ChangeProductPriceHandler;
use App\Catalog\Application\ChangeProductStock\ChangeProductStock;
use App\Catalog\Application\ChangeProductStock\ChangeProductStockHandler;
use App\Catalog\Application\RemoveProduct\RemoveProduct;
use App\Catalog\Application\RemoveProduct\RemoveProductHandler;
use App\Catalog\Domain\Event\ProductChanged;
use App\Catalog\Domain\Event\ProductRemoved;
use App\Catalog\Domain\Product\ProductNotFound;
use Tests\Support\CatalogMother;
use Tests\Support\InMemoryProductRepository;
use Tests\Support\SpyEventBus;

beforeEach(function (): void {
    $this->products = new InMemoryProductRepository(CatalogMother::product(id: 7, priceCents: 9999, stock: 10));
    $this->events = new SpyEventBus;
});

it('changes the price and publishes the change', function (): void {
    (new ChangeProductPriceHandler($this->products, $this->events))(new ChangeProductPrice(7, 7999));

    expect($this->products->products[7]->price()->cents())->toBe(7999)
        ->and($this->events->published)->toEqual([new ProductChanged(7)]);
});

it('changes the stock and publishes the change', function (): void {
    (new ChangeProductStockHandler($this->products, $this->events))(new ChangeProductStock(7, 0));

    expect($this->products->products[7]->stock()->units())->toBe(0)
        ->and($this->events->published)->toEqual([new ProductChanged(7)]);
});

it('publishes nothing when the value is unchanged', function (): void {
    (new ChangeProductPriceHandler($this->products, $this->events))(new ChangeProductPrice(7, 9999));

    expect($this->events->published)->toBe([]);
});

it('removes a product and publishes the removal', function (): void {
    (new RemoveProductHandler($this->products, $this->events))(new RemoveProduct(7));

    expect($this->products->products)->toBe([])
        ->and($this->events->published)->toEqual([new ProductRemoved(7)]);
});

it('fails for an unknown product', function (): void {
    (new ChangeProductStockHandler($this->products, $this->events))(new ChangeProductStock(8, 1));
})->throws(ProductNotFound::class);

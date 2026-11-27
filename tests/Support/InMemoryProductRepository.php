<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Catalog\Domain\Product\Product;
use App\Catalog\Domain\Product\ProductId;
use App\Catalog\Domain\Product\ProductNotFound;
use App\Catalog\Domain\Product\ProductRepository;

final class InMemoryProductRepository implements ProductRepository
{
    /** @var array<int, Product> */
    public array $products = [];

    public function __construct(Product ...$products)
    {
        foreach ($products as $product) {
            $this->products[$product->id()->value()] = $product;
        }
    }

    public function get(ProductId $id): Product
    {
        return $this->products[$id->value()] ?? throw ProductNotFound::withId($id);
    }

    public function save(Product $product): void
    {
        $this->products[$product->id()->value()] = $product;
    }

    public function remove(Product $product): void
    {
        unset($this->products[$product->id()->value()]);
    }
}

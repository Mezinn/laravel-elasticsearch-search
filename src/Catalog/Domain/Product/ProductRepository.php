<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Product;

interface ProductRepository
{
    /**
     * @throws ProductNotFound
     */
    public function get(ProductId $id): Product;

    public function save(Product $product): void;

    public function remove(Product $product): void;
}

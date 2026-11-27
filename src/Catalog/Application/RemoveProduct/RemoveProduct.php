<?php

declare(strict_types=1);

namespace App\Catalog\Application\RemoveProduct;

final readonly class RemoveProduct
{
    public function __construct(public int $productId) {}
}

<?php

declare(strict_types=1);

namespace App\Catalog\Application\ChangeProductPrice;

final readonly class ChangeProductPrice
{
    public function __construct(
        public int $productId,
        public int $priceCents,
    ) {}
}

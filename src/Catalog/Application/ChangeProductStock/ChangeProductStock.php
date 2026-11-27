<?php

declare(strict_types=1);

namespace App\Catalog\Application\ChangeProductStock;

final readonly class ChangeProductStock
{
    public function __construct(
        public int $productId,
        public int $units,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Search\Domain\Result;

use App\Shared\Domain\Money;

final readonly class SuggestedProduct
{
    public function __construct(
        public int $id,
        public string $name,
        public string $brand,
        public Money $price,
    ) {}
}

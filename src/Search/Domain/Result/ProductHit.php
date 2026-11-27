<?php

declare(strict_types=1);

namespace App\Search\Domain\Result;

use App\Shared\Domain\Money;

final readonly class ProductHit
{
    /**
     * @param string|null $highlightedName HTML-escaped name with matches wrapped in <mark>
     */
    public function __construct(
        public int $id,
        public string $sku,
        public string $name,
        public ?string $highlightedName,
        public Reference $brand,
        public Reference $category,
        public string $color,
        public string $material,
        public Money $price,
        public int $stock,
        public ?float $rating,
        public int $reviewCount,
        public ?float $score,
    ) {}

    public function inStock(): bool
    {
        return $this->stock > 0;
    }
}

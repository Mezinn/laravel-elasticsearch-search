<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Product;

use App\Shared\Domain\Slug;

/**
 * Filterable attributes. Values are keys; labels live in the lang/{locale}/attributes.php files.
 */
final readonly class ProductSpecs
{
    private function __construct(
        private Slug $color,
        private Slug $material,
    ) {}

    public static function of(Slug $color, Slug $material): self
    {
        return new self($color, $material);
    }

    public function color(): Slug
    {
        return $this->color;
    }

    public function material(): Slug
    {
        return $this->material;
    }
}

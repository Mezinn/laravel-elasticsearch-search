<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Catalog;

/**
 * Everything the index needs to know about one product, read straight from the catalogue
 * tables. Search's own view of a product: it never loads Catalog classes.
 */
final readonly class ProductSnapshot
{
    /**
     * @param array<string, string> $name locale => text
     * @param array<string, string> $description locale => text
     * @param array<string, string> $categoryName locale => text
     * @param int $version updated_at in microseconds, used as the external document version
     */
    public function __construct(
        public int $id,
        public string $sku,
        public array $name,
        public array $description,
        public string $brandSlug,
        public string $brandName,
        public string $categorySlug,
        public array $categoryName,
        public string $departmentSlug,
        public string $color,
        public string $material,
        public int $priceCents,
        public int $stock,
        public ?float $rating,
        public int $reviewCount,
        public int $salesCount,
        public string $createdAt,
        public int $version,
    ) {}
}

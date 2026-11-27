<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Elasticsearch;

use App\Search\Infrastructure\Catalog\ProductSnapshot;
use App\Shared\Domain\Locale;

final class ProductDocument
{
    /**
     * @return array<string, mixed>
     */
    public static function from(ProductSnapshot $product): array
    {
        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => self::locales($product->name),
            'description' => self::locales($product->description),
            'brand' => ['slug' => $product->brandSlug, 'name' => $product->brandName],
            'category' => [
                'slug' => $product->categorySlug,
                'department' => $product->departmentSlug,
                'name' => self::locales($product->categoryName),
            ],
            'color' => $product->color,
            'material' => $product->material,
            'price' => $product->priceCents / 100,
            'stock' => $product->stock,
            'in_stock' => $product->stock > 0,
            'rating' => $product->rating,
            'review_count' => $product->reviewCount,
            'sales_count' => $product->salesCount,
            'created_at' => $product->createdAt,
        ];
    }

    /**
     * Only the locales the mapping knows: an extra key would fail the whole document.
     *
     * @param array<string, string> $texts
     * @return array<string, string>
     */
    private static function locales(array $texts): array
    {
        return array_intersect_key($texts, array_flip(Locale::codes()));
    }
}

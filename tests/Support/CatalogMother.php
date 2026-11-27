<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Catalog\Domain\Brand\Brand;
use App\Catalog\Domain\Brand\BrandId;
use App\Catalog\Domain\Category\CategoryId;
use App\Catalog\Domain\Product\Product;
use App\Catalog\Domain\Product\ProductId;
use App\Catalog\Domain\Product\ProductSpecs;
use App\Catalog\Domain\Product\Rating;
use App\Catalog\Domain\Product\Sku;
use App\Catalog\Domain\Product\Stock;
use App\Shared\Domain\LocalizedText;
use App\Shared\Domain\Money;
use App\Shared\Domain\Slug;

/**
 * Builds domain objects with sensible defaults for unit tests.
 */
final class CatalogMother
{
    public static function product(int $id = 1, int $priceCents = 9999, int $stock = 10): Product
    {
        return Product::reconstitute(
            id: ProductId::fromInt($id),
            sku: Sku::fromString(sprintf('KES-%07d', $id)),
            brandId: BrandId::fromInt(1),
            categoryId: CategoryId::fromInt(1),
            name: LocalizedText::fromArray([
                'en' => 'Kestrel Audio Aero Wireless Headphones, Black',
                'de' => 'Kestrel Audio Aero Kabellose Kopfhörer, Schwarz',
                'pl' => 'Słuchawki bezprzewodowe Kestrel Audio Aero, czarny',
            ]),
            description: LocalizedText::fromArray(['en' => 'Light.', 'de' => 'Leicht.', 'pl' => 'Lekkie.']),
            specs: ProductSpecs::of(Slug::fromString('black'), Slug::fromString('plastic')),
            price: Money::fromCents($priceCents),
            stock: Stock::of($stock),
            rating: Rating::of(4.5, 12),
        );
    }

    public static function brand(int $id = 1, string $slug = 'kestrel-audio', string $name = 'Kestrel Audio'): Brand
    {
        return Brand::reconstitute(BrandId::fromInt($id), Slug::fromString($slug), $name);
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Persistence;

use App\Catalog\Domain\Brand\BrandId;
use App\Catalog\Domain\Category\CategoryId;
use App\Catalog\Domain\Product\Product;
use App\Catalog\Domain\Product\ProductId;
use App\Catalog\Domain\Product\ProductNotFound;
use App\Catalog\Domain\Product\ProductRepository;
use App\Catalog\Domain\Product\ProductSpecs;
use App\Catalog\Domain\Product\Rating;
use App\Catalog\Domain\Product\Sku;
use App\Catalog\Domain\Product\Stock;
use App\Shared\Domain\LocalizedText;
use App\Shared\Domain\Money;
use App\Shared\Domain\Slug;

final readonly class EloquentProductRepository implements ProductRepository
{
    public function get(ProductId $id): Product
    {
        $record = ProductRecord::query()->find($id->value());

        if (! $record instanceof ProductRecord) {
            throw ProductNotFound::withId($id);
        }

        return Product::reconstitute(
            id: ProductId::fromInt($record->id),
            sku: Sku::fromString($record->sku),
            brandId: BrandId::fromInt($record->brand_id),
            categoryId: CategoryId::fromInt($record->category_id),
            name: LocalizedText::fromArray($record->name),
            description: LocalizedText::fromArray($record->description),
            specs: ProductSpecs::of(
                Slug::fromString($record->specs['color'] ?? ''),
                Slug::fromString($record->specs['material'] ?? ''),
            ),
            price: Money::fromCents($record->price_cents),
            stock: Stock::of($record->stock),
            rating: $record->rating === null ? Rating::unrated() : Rating::of($record->rating, $record->review_count),
        );
    }

    public function save(Product $product): void
    {
        ProductRecord::query()->whereKey($product->id()->value())->firstOrFail()->update([
            'price_cents' => $product->price()->cents(),
            'stock' => $product->stock()->units(),
        ]);
    }

    public function remove(Product $product): void
    {
        ProductRecord::query()->whereKey($product->id()->value())->delete();
    }
}

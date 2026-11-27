<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Product;

use App\Catalog\Domain\Brand\BrandId;
use App\Catalog\Domain\Category\CategoryId;
use App\Catalog\Domain\Event\ProductChanged;
use App\Catalog\Domain\Event\ProductRemoved;
use App\Shared\Domain\AggregateRoot;
use App\Shared\Domain\LocalizedText;
use App\Shared\Domain\Money;
use App\Shared\Domain\RecordsEvents;

final class Product implements AggregateRoot
{
    use RecordsEvents;

    private function __construct(
        private readonly ProductId $id,
        private readonly Sku $sku,
        private readonly BrandId $brandId,
        private readonly CategoryId $categoryId,
        private readonly LocalizedText $name,
        private readonly LocalizedText $description,
        private readonly ProductSpecs $specs,
        private Money $price,
        private Stock $stock,
        private readonly Rating $rating,
    ) {}

    public static function reconstitute(
        ProductId $id,
        Sku $sku,
        BrandId $brandId,
        CategoryId $categoryId,
        LocalizedText $name,
        LocalizedText $description,
        ProductSpecs $specs,
        Money $price,
        Stock $stock,
        Rating $rating,
    ): self {
        return new self($id, $sku, $brandId, $categoryId, $name, $description, $specs, $price, $stock, $rating);
    }

    public function changePrice(Money $price): void
    {
        if ($this->price->equals($price)) {
            return;
        }

        $this->price = $price;
        $this->record(new ProductChanged($this->id->value()));
    }

    public function changeStock(Stock $stock): void
    {
        if ($this->stock->equals($stock)) {
            return;
        }

        $this->stock = $stock;
        $this->record(new ProductChanged($this->id->value()));
    }

    public function remove(): void
    {
        $this->record(new ProductRemoved($this->id->value()));
    }

    public function id(): ProductId
    {
        return $this->id;
    }

    public function sku(): Sku
    {
        return $this->sku;
    }

    public function brandId(): BrandId
    {
        return $this->brandId;
    }

    public function categoryId(): CategoryId
    {
        return $this->categoryId;
    }

    public function name(): LocalizedText
    {
        return $this->name;
    }

    public function description(): LocalizedText
    {
        return $this->description;
    }

    public function specs(): ProductSpecs
    {
        return $this->specs;
    }

    public function price(): Money
    {
        return $this->price;
    }

    public function stock(): Stock
    {
        return $this->stock;
    }

    public function rating(): Rating
    {
        return $this->rating;
    }
}

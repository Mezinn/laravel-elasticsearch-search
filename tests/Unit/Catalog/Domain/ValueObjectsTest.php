<?php

declare(strict_types=1);

use App\Catalog\Domain\Product\ProductId;
use App\Catalog\Domain\Product\Rating;
use App\Catalog\Domain\Product\Sku;
use App\Catalog\Domain\Product\Stock;
use App\Shared\Domain\InvalidValue;

it('accepts valid values', function (): void {
    expect(ProductId::fromInt(42)->value())->toBe(42)
        ->and(Sku::fromString('NOR-0000042')->value())->toBe('NOR-0000042')
        ->and(Stock::of(0)->isAvailable())->toBeFalse()
        ->and(Stock::of(3)->isAvailable())->toBeTrue()
        ->and(Rating::of(4.5, 12)->average())->toBe(4.5)
        ->and(Rating::unrated()->average())->toBeNull();
});

it('rejects invalid values', function (Closure $make): void {
    $make();
})->with([
    'zero id' => [fn () => ProductId::fromInt(0)],
    'lowercase sku' => [fn () => Sku::fromString('nor-0000042')],
    'sku with spaces' => [fn () => Sku::fromString('NOR 42')],
    'negative stock' => [fn () => Stock::of(-1)],
    'rating above five' => [fn () => Rating::of(5.5, 3)],
    'rating without reviews' => [fn () => Rating::of(4.0, 0)],
])->throws(InvalidValue::class);

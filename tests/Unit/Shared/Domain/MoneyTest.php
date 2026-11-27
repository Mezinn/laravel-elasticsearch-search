<?php

declare(strict_types=1);

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Money;

it('converts between cents and euros', function (): void {
    expect(Money::fromCents(12999)->euros())->toBe(129.99)
        ->and(Money::fromEuros(129.99)->cents())->toBe(12999)
        ->and(Money::fromEuros(0.1 + 0.2)->cents())->toBe(30);
});

it('rejects negative amounts', function (): void {
    Money::fromCents(-1);
})->throws(InvalidValue::class);

it('compares amounts', function (): void {
    expect(Money::fromCents(100)->equals(Money::fromEuros(1.0)))->toBeTrue()
        ->and(Money::fromCents(101)->isGreaterThan(Money::fromCents(100)))->toBeTrue()
        ->and(Money::fromCents(100)->isGreaterThan(Money::fromCents(100)))->toBeFalse();
});

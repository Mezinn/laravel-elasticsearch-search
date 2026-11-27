<?php

declare(strict_types=1);

namespace App\Search\Domain\Criteria;

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Money;

/**
 * Inclusive price bounds; either side may be open, but not both.
 */
final readonly class PriceRange
{
    private function __construct(
        private ?Money $min,
        private ?Money $max,
    ) {}

    public static function between(?Money $min, ?Money $max): ?self
    {
        if ($min === null && $max === null) {
            return null;
        }

        if ($min !== null && $max !== null && $min->isGreaterThan($max)) {
            throw new InvalidValue('The minimum price must not be above the maximum.');
        }

        return new self($min, $max);
    }

    public function min(): ?Money
    {
        return $this->min;
    }

    public function max(): ?Money
    {
        return $this->max;
    }
}

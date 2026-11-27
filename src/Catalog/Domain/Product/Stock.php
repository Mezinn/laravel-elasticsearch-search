<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Product;

use App\Shared\Domain\InvalidValue;

final readonly class Stock
{
    /**
     * @param non-negative-int $units
     */
    private function __construct(private int $units) {}

    public static function of(int $units): self
    {
        if ($units < 0) {
            throw new InvalidValue(sprintf('Stock cannot be negative, got %d.', $units));
        }

        return new self($units);
    }

    /**
     * @return non-negative-int
     */
    public function units(): int
    {
        return $this->units;
    }

    public function isAvailable(): bool
    {
        return $this->units > 0;
    }

    public function equals(self $other): bool
    {
        return $this->units === $other->units;
    }
}

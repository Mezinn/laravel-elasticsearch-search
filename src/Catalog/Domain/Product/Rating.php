<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Product;

use App\Shared\Domain\InvalidValue;

/**
 * Average review score with the number of reviews behind it.
 */
final readonly class Rating
{
    /**
     * @param non-negative-int $reviews
     */
    private function __construct(
        private ?float $average,
        private int $reviews,
    ) {}

    public static function unrated(): self
    {
        return new self(null, 0);
    }

    public static function of(float $average, int $reviews): self
    {
        if ($average < 1.0 || $average > 5.0) {
            throw new InvalidValue(sprintf('Rating must be between 1 and 5, got %s.', $average));
        }

        if ($reviews < 1) {
            throw new InvalidValue('A rating needs at least one review.');
        }

        return new self($average, $reviews);
    }

    public function average(): ?float
    {
        return $this->average;
    }

    /**
     * @return non-negative-int
     */
    public function reviews(): int
    {
        return $this->reviews;
    }
}

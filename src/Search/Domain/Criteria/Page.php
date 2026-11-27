<?php

declare(strict_types=1);

namespace App\Search\Domain\Criteria;

use App\Shared\Domain\InvalidValue;

final readonly class Page
{
    /** Results beyond this point can't be paged to; narrowing the search is the way there. */
    public const int MAX_REACHABLE_RESULTS = 10_000;

    public const int MAX_SIZE = 100;

    public const int DEFAULT_SIZE = 24;

    /**
     * @param positive-int $number
     * @param positive-int $size
     */
    private function __construct(
        private int $number,
        private int $size,
    ) {}

    public static function of(int $number, int $size = self::DEFAULT_SIZE): self
    {
        if ($number < 1) {
            throw new InvalidValue(sprintf('Page number must be at least 1, got %d.', $number));
        }

        if ($size < 1 || $size > self::MAX_SIZE) {
            throw new InvalidValue(sprintf('Page size must be between 1 and %d, got %d.', self::MAX_SIZE, $size));
        }

        if ($number * $size > self::MAX_REACHABLE_RESULTS) {
            throw new InvalidValue(sprintf('Only the first %d results can be paged through.', self::MAX_REACHABLE_RESULTS));
        }

        return new self($number, $size);
    }

    public static function first(): self
    {
        return new self(1, self::DEFAULT_SIZE);
    }

    /**
     * @return positive-int
     */
    public function number(): int
    {
        return $this->number;
    }

    /**
     * @return positive-int
     */
    public function size(): int
    {
        return $this->size;
    }
}

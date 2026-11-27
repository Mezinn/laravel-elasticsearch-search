<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Category;

use App\Shared\Domain\InvalidValue;

final readonly class CategoryId
{
    /**
     * @param positive-int $value
     */
    private function __construct(private int $value) {}

    public static function fromInt(int $value): self
    {
        if ($value < 1) {
            throw new InvalidValue(sprintf('Category id must be positive, got %d.', $value));
        }

        return new self($value);
    }

    /**
     * @return positive-int
     */
    public function value(): int
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}

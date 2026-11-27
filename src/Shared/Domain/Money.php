<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * A non-negative euro amount, stored in cents.
 */
final readonly class Money
{
    public const string CURRENCY = 'EUR';

    private function __construct(private int $cents) {}

    public static function fromCents(int $cents): self
    {
        if ($cents < 0) {
            throw new InvalidValue(sprintf('Money cannot be negative, got %d cents.', $cents));
        }

        return new self($cents);
    }

    public static function fromEuros(float $euros): self
    {
        return self::fromCents((int) round($euros * 100));
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function euros(): float
    {
        return $this->cents / 100;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Product;

use App\Shared\Domain\InvalidValue;

/**
 * Stock keeping unit, e.g. "NOR-0000042".
 */
final readonly class Sku
{
    private const string PATTERN = '/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/';

    /**
     * @param non-empty-string $value
     */
    private function __construct(private string $value) {}

    public static function fromString(string $value): self
    {
        if ($value === '' || mb_strlen($value) > 32 || preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidValue(sprintf('"%s" is not a valid SKU.', $value));
        }

        return new self($value);
    }

    /**
     * @return non-empty-string
     */
    public function value(): string
    {
        return $this->value;
    }
}

<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Lowercase, dash-separated identifier used in URLs and facet filters.
 */
final readonly class Slug
{
    private const string PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * @param non-empty-string $value
     */
    private function __construct(private string $value) {}

    public static function fromString(string $value): self
    {
        if ($value === '' || preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidValue(sprintf('"%s" is not a valid slug.', $value));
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

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}

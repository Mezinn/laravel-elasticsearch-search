<?php

declare(strict_types=1);

namespace App\Search\Domain\Criteria;

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Slug;

/**
 * Values the user ticked, per facet. OR within a facet, AND across facets.
 */
final readonly class FacetSelection
{
    private const int MAX_VALUES = 50;

    /**
     * @param list<Slug> $departments
     * @param list<Slug> $categories
     * @param list<Slug> $brands
     * @param list<Slug> $colors
     * @param list<Slug> $materials
     */
    private function __construct(
        private array $departments,
        private array $categories,
        private array $brands,
        private array $colors,
        private array $materials,
    ) {}

    public static function none(): self
    {
        return new self([], [], [], [], []);
    }

    /**
     * @param list<string> $departments
     * @param list<string> $categories
     * @param list<string> $brands
     * @param list<string> $colors
     * @param list<string> $materials
     */
    public static function of(
        array $departments = [],
        array $categories = [],
        array $brands = [],
        array $colors = [],
        array $materials = [],
    ): self {
        return new self(
            self::slugs($departments),
            self::slugs($categories),
            self::slugs($brands),
            self::slugs($colors),
            self::slugs($materials),
        );
    }

    /**
     * @return list<string>
     */
    public function departments(): array
    {
        return self::values($this->departments);
    }

    /**
     * @return list<string>
     */
    public function categories(): array
    {
        return self::values($this->categories);
    }

    /**
     * @return list<string>
     */
    public function brands(): array
    {
        return self::values($this->brands);
    }

    /**
     * @return list<string>
     */
    public function colors(): array
    {
        return self::values($this->colors);
    }

    /**
     * @return list<string>
     */
    public function materials(): array
    {
        return self::values($this->materials);
    }

    /**
     * @param list<string> $values
     * @return list<Slug>
     */
    private static function slugs(array $values): array
    {
        $values = array_values(array_unique($values));

        if (count($values) > self::MAX_VALUES) {
            throw new InvalidValue(sprintf('At most %d values can be selected per facet.', self::MAX_VALUES));
        }

        return array_map(Slug::fromString(...), $values);
    }

    /**
     * @param list<Slug> $slugs
     * @return list<string>
     */
    private static function values(array $slugs): array
    {
        return array_map(static fn (Slug $slug): string => $slug->value(), $slugs);
    }
}

<?php

declare(strict_types=1);

namespace App\Search\Domain\Result;

final readonly class Suggestions
{
    /**
     * @param list<SuggestedProduct> $products
     * @param list<FacetValue> $brands
     * @param list<FacetValue> $categories
     */
    public function __construct(
        public array $products,
        public array $brands,
        public array $categories,
        public int $tookMs,
    ) {}
}

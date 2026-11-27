<?php

declare(strict_types=1);

namespace App\Search\Domain\Result;

final readonly class SearchResult
{
    /**
     * @param list<ProductHit> $products
     * @param list<Facet> $facets
     * @param bool $totalIsExact false when the count stopped at the reachable maximum
     */
    public function __construct(
        public array $products,
        public array $facets,
        public int $total,
        public bool $totalIsExact,
        public int $tookMs,
        public bool $fuzzy = false,
    ) {}

    public function isEmpty(): bool
    {
        return $this->total === 0;
    }

    /**
     * Marks this result as the typo-tolerant retry of an exact search that took $exactTookMs.
     */
    public function asFuzzyRetryOf(int $exactTookMs): self
    {
        return new self($this->products, $this->facets, $this->total, $this->totalIsExact, $this->tookMs + $exactTookMs, true);
    }
}

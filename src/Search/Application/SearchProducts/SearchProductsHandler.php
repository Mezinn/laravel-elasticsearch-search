<?php

declare(strict_types=1);

namespace App\Search\Application\SearchProducts;

use App\Search\Domain\Criteria\MatchMode;
use App\Search\Domain\ProductSearchEngine;
use App\Search\Domain\Result\SearchResult;

/**
 * Typo tolerance is a fallback, not part of every query: the exact search runs first, and
 * only when it finds nothing does the search run again with fuzzy matching. Fuzzy matching
 * is by far the most expensive part of a query, and a correctly spelled one doesn't need it.
 */
final readonly class SearchProductsHandler
{
    public function __construct(private ProductSearchEngine $engine) {}

    public function __invoke(SearchProducts $query): SearchResult
    {
        $result = $this->engine->search($query->criteria, MatchMode::Exact);

        if (! $result->isEmpty() || $query->criteria->text() === null) {
            return $result;
        }

        return $this->engine->search($query->criteria, MatchMode::Fuzzy)->asFuzzyRetryOf($result->tookMs);
    }
}

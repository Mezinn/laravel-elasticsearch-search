<?php

declare(strict_types=1);

namespace App\Search\Domain;

use App\Search\Domain\Criteria\MatchMode;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\Result\SearchResult;
use App\Search\Domain\Result\Suggestions;
use App\Shared\Domain\Locale;

interface ProductSearchEngine
{
    public function search(SearchCriteria $criteria, MatchMode $mode): SearchResult;

    /**
     * @param positive-int $limit
     */
    public function suggest(string $prefix, Locale $locale, int $limit): Suggestions;
}

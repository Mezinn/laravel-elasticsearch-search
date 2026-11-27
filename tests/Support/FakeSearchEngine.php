<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Search\Domain\Criteria\MatchMode;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\ProductSearchEngine;
use App\Search\Domain\Result\SearchResult;
use App\Search\Domain\Result\Suggestions;
use App\Shared\Domain\Locale;

final class FakeSearchEngine implements ProductSearchEngine
{
    /** @var list<MatchMode> */
    public array $modes = [];

    /**
     * @param array<string, SearchResult> $results keyed by MatchMode case name
     */
    public function __construct(private readonly array $results) {}

    public function search(SearchCriteria $criteria, MatchMode $mode): SearchResult
    {
        $this->modes[] = $mode;

        return $this->results[$mode->name];
    }

    public function suggest(string $prefix, Locale $locale, int $limit): Suggestions
    {
        return new Suggestions([], [], [], 0);
    }
}

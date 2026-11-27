<?php

declare(strict_types=1);

use App\Search\Application\SearchProducts\SearchProducts;
use App\Search\Application\SearchProducts\SearchProductsHandler;
use App\Search\Domain\Criteria\MatchMode;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\Result\SearchResult;
use Tests\Support\FakeSearchEngine;

it('returns exact matches without trying fuzzy matching', function (): void {
    $engine = new FakeSearchEngine(['Exact' => new SearchResult([], [], 5, true, 4)]);

    $result = (new SearchProductsHandler($engine))(new SearchProducts(SearchCriteria::create(text: 'sofa')));

    expect($result->fuzzy)->toBeFalse()->and($engine->modes)->toBe([MatchMode::Exact]);
});

it('retries with fuzzy matching when nothing matches exactly', function (): void {
    $engine = new FakeSearchEngine([
        'Exact' => new SearchResult([], [], 0, true, 4),
        'Fuzzy' => new SearchResult([], [], 3, true, 11),
    ]);

    $result = (new SearchProductsHandler($engine))(new SearchProducts(SearchCriteria::create(text: 'sfoa')));

    expect($result->fuzzy)->toBeTrue()
        ->and($result->total)->toBe(3)
        ->and($result->tookMs)->toBe(15)
        ->and($engine->modes)->toBe([MatchMode::Exact, MatchMode::Fuzzy]);
});

it('does not retry a browse without text', function (): void {
    $engine = new FakeSearchEngine(['Exact' => new SearchResult([], [], 0, true, 2)]);

    (new SearchProductsHandler($engine))(new SearchProducts(SearchCriteria::create()));

    expect($engine->modes)->toBe([MatchMode::Exact]);
});

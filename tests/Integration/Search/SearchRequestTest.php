<?php

declare(strict_types=1);

use App\Search\Domain\Criteria\FacetSelection;
use App\Search\Domain\Criteria\MatchMode;
use App\Search\Domain\Criteria\PriceRange;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\Criteria\Sort;
use App\Search\Infrastructure\Elasticsearch\ElasticsearchProductSearchEngine;
use App\Shared\Domain\Locale;
use App\Shared\Domain\Money;

function requestBody(SearchCriteria $criteria, MatchMode $mode = MatchMode::Exact): array
{
    return json(app(ElasticsearchProductSearchEngine::class)->request($criteria, $mode)->build());
}

it('browses with match_all ordered by stock and popularity when there is no text', function (): void {
    $body = requestBody(SearchCriteria::create());

    expect($body['query']['function_score']['query'])->toBe(['match_all' => []])
        ->and($body)->not->toHaveKey('highlight')
        ->and(array_keys($body['aggs']))->toBe(['department', 'category', 'brand', 'price', 'color', 'material']);
});

it('combines an exact, a phrase and a SKU clause, adding fuzziness only in fuzzy mode', function (): void {
    $exact = requestBody(SearchCriteria::create(text: 'wireless headphones'))['query']['function_score']['query']['bool'];
    $fuzzy = requestBody(SearchCriteria::create(text: 'wireles hedphones'), MatchMode::Fuzzy)['query']['function_score']['query']['bool'];

    expect(array_map(array_key_first(...), $exact['should']))->toBe(['multi_match', 'match_phrase', 'term'])
        ->and($exact['should'][0]['multi_match'])->toMatchArray(['type' => 'cross_fields', 'operator' => 'and', '_name' => 'exact'])
        ->and($exact['minimum_should_match'])->toBe(1)
        ->and(array_map(array_key_first(...), $fuzzy['should']))->toBe(['multi_match', 'match_phrase', 'term', 'multi_match'])
        ->and($fuzzy['should'][3]['multi_match'])->toMatchArray(['fuzziness' => 'AUTO', 'prefix_length' => 1, '_name' => 'fuzzy']);
});

it('searches the requested language and folds Polish diacritics', function (): void {
    $german = requestBody(SearchCriteria::create(text: 'kopfhörer', locale: Locale::German));
    $polish = requestBody(SearchCriteria::create(text: 'sluchawki', locale: Locale::Polish));

    expect($german['query']['function_score']['query']['bool']['should'][0]['multi_match']['fields'])->toContain('name.de^3', 'category.name.de^1.5')
        ->and($german['_source'])->toContain('name.de')
        ->and($german['highlight']['fields'])->toHaveKey('name.de')
        ->and($polish['query']['function_score']['query']['bool']['should'][0]['multi_match']['fields'])->toContain('name.pl.folded^2');
});

it('drops the relevance boosts when sorting by a field', function (): void {
    $body = requestBody(SearchCriteria::create(text: 'sofa', sort: Sort::PriceAscending));

    expect($body['query'])->not->toHaveKey('function_score')
        ->and($body['sort'])->toBe([['price' => ['order' => 'asc']]]);
});

it('turns selections into post_filter and stock into a hard filter', function (): void {
    $body = requestBody(SearchCriteria::create(
        selection: FacetSelection::of(brands: ['nordvik']),
        price: PriceRange::between(Money::fromCents(5000), null),
        inStockOnly: true,
    ));

    expect($body['query']['function_score']['query']['bool']['filter'])->toBe([['term' => ['in_stock' => true]]])
        ->and($body['post_filter'])->toBe(['bool' => ['filter' => [
            ['terms' => ['brand.slug' => ['nordvik']]],
            ['range' => ['price' => ['gte' => 50.0]]],
        ]]]);
});

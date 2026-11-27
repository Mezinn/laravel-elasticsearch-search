<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MultiMatch;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Term;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\FieldModifier;
use App\Shared\Infrastructure\Elasticsearch\Search\RangeFacet;
use App\Shared\Infrastructure\Elasticsearch\Search\SearchRequestBuilder;
use App\Shared\Infrastructure\Elasticsearch\Search\SortOrder;
use App\Shared\Infrastructure\Elasticsearch\Search\TermsFacet;

it('defaults to match_all, the first page and a capped hit count', function (): void {
    expect(json((new SearchRequestBuilder)->build()))->toBe([
        'query' => ['match_all' => []],
        'from' => 0,
        'size' => 20,
        'track_total_hits' => 10_000,
    ]);
});

it('puts hard filters next to the query in filter context', function (): void {
    $body = (new SearchRequestBuilder)
        ->query(new MultiMatch('tv', ['name.en']))
        ->filter(new Term('in_stock', true))
        ->build();

    expect(json($body)['query'])->toBe(['bool' => [
        'must' => [['multi_match' => ['query' => 'tv', 'fields' => ['name.en']]]],
        'filter' => [['term' => ['in_stock' => true]]],
    ]]);
});

it('aggregates facets without a post_filter while nothing is selected', function (): void {
    $body = json((new SearchRequestBuilder)
        ->facet(new TermsFacet('brand', 'brand.slug', size: 5))
        ->facet(new TermsFacet('color', 'color'))
        ->build());

    expect($body)->not->toHaveKey('post_filter')
        ->and($body['aggs'])->toBe([
            'brand' => ['terms' => ['field' => 'brand.slug', 'size' => 5]],
            'color' => ['terms' => ['field' => 'color', 'size' => 20]],
        ]);
});

it('filters hits by a selection but keeps that facet\'s own counts unfiltered', function (): void {
    $body = json((new SearchRequestBuilder)
        ->facet(new TermsFacet('brand', 'brand.slug', selected: ['nordvik', 'altura']))
        ->facet(new TermsFacet('color', 'color'))
        ->build());

    expect($body['post_filter'])->toBe(['terms' => ['brand.slug' => ['nordvik', 'altura']]])
        ->and($body['aggs']['brand'])->toBe(['terms' => ['field' => 'brand.slug', 'size' => 20]])
        ->and($body['aggs']['color'])->toBe([
            'filter' => ['terms' => ['brand.slug' => ['nordvik', 'altura']]],
            'aggs' => ['color' => ['terms' => ['field' => 'color', 'size' => 20]]],
        ]);
});

it('applies every other selection to each facet', function (): void {
    $body = json((new SearchRequestBuilder)
        ->facet(new TermsFacet('brand', 'brand.slug', selected: ['nordvik']))
        ->facet(new TermsFacet('color', 'color', selected: ['black']))
        ->facet(new RangeFacet('price', 'price', [50], min: 10.0, max: 100.0))
        ->build());

    $brand = ['terms' => ['brand.slug' => ['nordvik']]];
    $color = ['terms' => ['color' => ['black']]];
    $price = ['range' => ['price' => ['gte' => 10.0, 'lte' => 100.0]]];

    expect($body['post_filter'])->toBe(['bool' => ['filter' => [$brand, $color, $price]]])
        ->and($body['aggs']['brand']['filter'])->toBe(['bool' => ['filter' => [$color, $price]]])
        ->and($body['aggs']['color']['filter'])->toBe(['bool' => ['filter' => [$brand, $price]]])
        ->and($body['aggs']['price']['filter'])->toBe(['bool' => ['filter' => [$brand, $color]]]);
});

it('adds boosts on top of a 1.0 baseline', function (): void {
    $body = json((new SearchRequestBuilder)
        ->boostWhere(new Term('in_stock', true), 0.5)
        ->boostByField('sales_count', 0.25, FieldModifier::Log1p)
        ->build());

    expect($body['query']['function_score']['functions'])->toBe([
        ['weight' => 1.0],
        ['filter' => ['term' => ['in_stock' => true]], 'weight' => 0.5],
        ['field_value_factor' => ['field' => 'sales_count', 'modifier' => 'log1p', 'factor' => 1.0, 'missing' => 0.0], 'weight' => 0.25],
    ])->and($body['query']['function_score']['score_mode'])->toBe('sum')
        ->and($body['query']['function_score']['boost_mode'])->toBe('multiply');
});

it('translates a page into from and size', function (): void {
    $body = (new SearchRequestBuilder)->page(3, 24)->build();

    expect($body['from'])->toBe(48)->and($body['size'])->toBe(24);
});

it('refuses to page past the result window', function (): void {
    (new SearchRequestBuilder)->page(101, 100);
})->throws(InvalidArgumentException::class, 'result window');

it('adds sorting, source filtering and an HTML-safe highlight', function (): void {
    $body = json((new SearchRequestBuilder)
        ->sortBy('price', SortOrder::Descending)
        ->source(['id', 'name.en'])
        ->highlight('name.en')
        ->build());

    expect($body['sort'])->toBe([['price' => ['order' => 'desc']]])
        ->and($body['_source'])->toBe(['id', 'name.en'])
        ->and($body['highlight']['encoder'])->toBe('html')
        ->and($body['highlight']['fields'])->toBe(['name.en' => []]);
});

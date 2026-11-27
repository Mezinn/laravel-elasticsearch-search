<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\BoolQuery;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Fuzziness;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MatchAll;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MatchPhrase;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MultiMatch;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MultiMatchType;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Operator;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Range;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Term;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Terms;

it('renders leaf queries', function (): void {
    expect(json(new MatchAll))->toBe(['match_all' => []])
        ->and(json(new Term('in_stock', true)))->toBe(['term' => ['in_stock' => true]])
        ->and(json(new Term('sku', 'abc', boost: 20.0)))->toBe(['term' => ['sku' => ['value' => 'abc', 'boost' => 20.0]]])
        ->and(json(new Terms('brand.slug', ['a', 'b'])))->toBe(['terms' => ['brand.slug' => ['a', 'b']]]);
});

it('refuses a terms query without values', function (): void {
    new Terms('brand.slug', []);
})->throws(InvalidArgumentException::class);

it('keeps only the range bounds that are set', function (): void {
    expect(json(new Range('price', gte: 50, lte: null)))->toBe(['range' => ['price' => ['gte' => 50]]]);
});

it('refuses a range without bounds', function (): void {
    new Range('price');
})->throws(InvalidArgumentException::class);

it('renders a fuzzy multi_match', function (): void {
    $query = new MultiMatch(
        text: 'hedphones',
        fields: ['name.en^3', 'brand.name'],
        type: MultiMatchType::BestFields,
        operator: Operator::And,
        fuzziness: Fuzziness::auto(),
        name: 'fuzzy',
    );

    expect(json($query))->toBe(['multi_match' => [
        'query' => 'hedphones',
        'fields' => ['name.en^3', 'brand.name'],
        'type' => 'best_fields',
        'operator' => 'and',
        'fuzziness' => 'AUTO',
        'prefix_length' => 1,
        'max_expansions' => 50,
        '_name' => 'fuzzy',
    ]]);
});

it('renders match_phrase with optional slop and boost', function (): void {
    expect(json(new MatchPhrase('name.en', 'trail shoes')))->toBe(['match_phrase' => ['name.en' => ['query' => 'trail shoes']]])
        ->and(json(new MatchPhrase('name.en', 'trail shoes', slop: 1, boost: 2.0)))
        ->toBe(['match_phrase' => ['name.en' => ['query' => 'trail shoes', 'slop' => 1, 'boost' => 2.0]]]);
});

it('renders only the bool clauses in use', function (): void {
    $query = new BoolQuery(
        must: [new MatchAll],
        filter: [new Term('in_stock', true), new Term('color', 'black')],
        minimumShouldMatch: 1,
    );

    expect(json($query))->toBe(['bool' => [
        'must' => [['match_all' => []]],
        'filter' => [['term' => ['in_stock' => true]], ['term' => ['color' => 'black']]],
        'minimum_should_match' => 1,
    ]])->and(json(new BoolQuery))->toBe(['bool' => []]);
});

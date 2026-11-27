<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation\FilterAggregation;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation\RangeAggregation;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation\TermsAggregation;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\FunctionScore;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MatchAll;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Term;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\BoostMode;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\FieldModifier;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\ScoreFunction;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\ScoreMode;

it('renders a function_score query', function (): void {
    $query = new FunctionScore(
        query: new MatchAll,
        functions: [
            ScoreFunction::weight(1.0),
            ScoreFunction::weight(0.5, new Term('in_stock', true)),
            ScoreFunction::fieldValueFactor('sales_count', 0.25, FieldModifier::Log1p),
        ],
        scoreMode: ScoreMode::Sum,
        boostMode: BoostMode::Multiply,
    );

    expect(json($query))->toBe(['function_score' => [
        'query' => ['match_all' => []],
        'functions' => [
            ['weight' => 1.0],
            ['filter' => ['term' => ['in_stock' => true]], 'weight' => 0.5],
            ['field_value_factor' => ['field' => 'sales_count', 'modifier' => 'log1p', 'factor' => 1.0, 'missing' => 0.0], 'weight' => 0.25],
        ],
        'score_mode' => 'sum',
        'boost_mode' => 'multiply',
    ]]);
});

it('renders terms and open-ended range aggregations', function (): void {
    expect(json(new TermsAggregation('brand.slug', size: 5)))->toBe(['terms' => ['field' => 'brand.slug', 'size' => 5]])
        ->and(json(new RangeAggregation('price', [[null, 25], [25, 100], [100, null]])))->toBe(['range' => [
            'field' => 'price',
            'ranges' => [
                ['key' => '*-25', 'to' => 25],
                ['key' => '25-100', 'from' => 25, 'to' => 100],
                ['key' => '100-*', 'from' => 100],
            ],
        ]]);
});

it('wraps aggregations in a filter', function (): void {
    $aggregation = new FilterAggregation(new Term('color', 'black'), ['brand' => new TermsAggregation('brand.slug')]);

    expect(json($aggregation))->toBe([
        'filter' => ['term' => ['color' => 'black']],
        'aggs' => ['brand' => ['terms' => ['field' => 'brand.slug', 'size' => 10]]],
    ]);
});

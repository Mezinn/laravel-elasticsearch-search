<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Elasticsearch\Search\Bucket;
use App\Shared\Infrastructure\Elasticsearch\Search\RangeFacet;
use App\Shared\Infrastructure\Elasticsearch\Search\SearchResponse;
use App\Shared\Infrastructure\Elasticsearch\Search\TermsFacet;
use App\Shared\Infrastructure\Elasticsearch\Search\UnexpectedPayload;

it('reads hits, totals and facets, unwrapping filtered aggregations', function (): void {
    $response = SearchResponse::fromArray([
        'took' => 7,
        'hits' => [
            'total' => ['value' => 10_000, 'relation' => 'gte'],
            'hits' => [['_id' => '42', '_score' => 1.5, '_source' => ['sku' => 'NOR-0000042'], 'highlight' => ['name.en' => ['<mark>Sofa</mark>']]]],
        ],
        'aggregations' => [
            'brand' => ['buckets' => [['key' => 'nordvik', 'doc_count' => 3], ['key' => 'altura', 'doc_count' => 2]]],
            'color' => ['doc_count' => 3, 'color' => ['buckets' => [['key' => 'black', 'doc_count' => 3]]]],
        ],
    ], [
        'brand' => new TermsFacet('brand', 'brand.slug', selected: ['nordvik']),
        'color' => new TermsFacet('color', 'color'),
    ]);

    expect($response->tookMs)->toBe(7)
        ->and($response->total)->toBe(10_000)
        ->and($response->totalIsExact)->toBeFalse()
        ->and($response->hits[0]->id)->toBe('42')
        ->and($response->hits[0]->score)->toBe(1.5)
        ->and($response->hits[0]->source->string('sku'))->toBe('NOR-0000042')
        ->and($response->hits[0]->highlighted('name.en'))->toBe('<mark>Sofa</mark>')
        ->and($response->facets['brand'])->toEqual([new Bucket('nordvik', 3, true), new Bucket('altura', 2, false)])
        ->and($response->facets['color'])->toEqual([new Bucket('black', 3, false)]);
});

it('keeps a selected value listed even when the aggregation did not return it', function (): void {
    $response = SearchResponse::fromArray([
        'took' => 1,
        'hits' => ['total' => ['value' => 0, 'relation' => 'eq'], 'hits' => []],
        'aggregations' => ['brand' => ['buckets' => [['key' => 'nordvik', 'doc_count' => 9]]]],
    ], ['brand' => new TermsFacet('brand', 'brand.slug', selected: ['tiny-brand'])]);

    expect($response->facets['brand'])->toEqual([new Bucket('nordvik', 9, false), new Bucket('tiny-brand', 0, true)]);
});

it('marks the range bucket that matches the selection', function (): void {
    $response = SearchResponse::fromArray([
        'took' => 1,
        'hits' => ['total' => ['value' => 0, 'relation' => 'eq'], 'hits' => []],
        'aggregations' => ['price' => ['buckets' => [
            ['key' => '*-25', 'to' => 25.0, 'doc_count' => 4],
            ['key' => '25-100', 'from' => 25.0, 'to' => 100.0, 'doc_count' => 7],
        ]]],
    ], ['price' => new RangeFacet('price', 'price', [25, 100], min: 25.0, max: 100.0)]);

    expect(array_map(static fn (Bucket $b): bool => $b->selected, $response->facets['price']))->toBe([false, true]);
});

it('fails loudly on a malformed response', function (): void {
    SearchResponse::fromArray(['took' => '7'], []);
})->throws(UnexpectedPayload::class);

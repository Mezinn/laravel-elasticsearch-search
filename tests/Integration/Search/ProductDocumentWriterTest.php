<?php

declare(strict_types=1);

use App\Search\Domain\Index\SearchIndex;
use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Search\Infrastructure\Elasticsearch\ProductDocumentWriter;
use App\Search\Infrastructure\Elasticsearch\ProductIndex;
use Tests\Support\CatalogFixtures;
use Tests\Support\UsesElasticsearch;

uses(UsesElasticsearch::class);

beforeEach(function (): void {
    $this->records = CatalogFixtures::seed();
    app(SearchIndex::class)->rebuild(static fn (int $written) => null);
    $this->alias = app(ProductIndex::class)->alias();
});

it('never lets a stale copy overwrite a newer document', function (): void {
    $reader = app(CatalogReader::class);
    $writer = app(ProductDocumentWriter::class);
    $id = $this->records['road']->id;

    // A rebuild reads the product...
    $stale = $reader->snapshots([$id]);

    // ...then the product changes and the newer copy is indexed...
    $this->travel(1)->seconds();
    $this->records['road']->update(['price_cents' => 4999]);
    $writer->write($reader->snapshots([$id]), [$this->alias]);

    // ...and only then the rebuild flushes the copy it read earlier.
    $result = $writer->write($stale, [$this->alias]);
    $this->refreshIndices();

    $document = self::read($this->elasticsearch()->get(['index' => $this->alias, 'id' => (string) $id]))->object('_source');

    expect($result->stale)->toBe(1)
        ->and($result->written)->toBe(0)
        ->and($document->float('price'))->toBe(49.99);
});

it('accepts a rewrite of the same version', function (): void {
    $snapshots = app(CatalogReader::class)->snapshots([$this->records['sofa']->id]);

    expect(app(ProductDocumentWriter::class)->write($snapshots, [$this->alias])->written)->toBe(1);
});

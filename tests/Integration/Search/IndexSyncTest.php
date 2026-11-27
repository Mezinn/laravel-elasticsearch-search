<?php

declare(strict_types=1);

use App\Catalog\Application\ChangeProductStock\ChangeProductStock;
use App\Catalog\Application\ChangeProductStock\ChangeProductStockHandler;
use App\Catalog\Application\RemoveProduct\RemoveProduct;
use App\Catalog\Application\RemoveProduct\RemoveProductHandler;
use App\Catalog\Application\RenameBrand\RenameBrand;
use App\Catalog\Application\RenameBrand\RenameBrandHandler;
use App\Search\Domain\Index\SearchIndex;
use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Search\Infrastructure\Elasticsearch\ProductIndex;
use App\Search\Infrastructure\Queue\SyncProductsJob;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildRegistry;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexManager;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CatalogFixtures;
use Tests\Support\UsesElasticsearch;

uses(UsesElasticsearch::class);

beforeEach(function (): void {
    $this->records = CatalogFixtures::seed();
    $this->alias = app(ProductIndex::class)->alias();
});

it('queues a sync on the search queue when the catalogue changes', function (): void {
    Queue::fake();
    $id = $this->records['sofa']->id;

    app(ChangeProductStockHandler::class)(new ChangeProductStock($id, 0));

    Queue::assertPushedOn(SyncProductsJob::QUEUE, SyncProductsJob::class, static fn (SyncProductsJob $job): bool => $job->productIds === [$id]);
});

it('updates the document when a product changes', function (): void {
    app(SearchIndex::class)->rebuild(static fn (int $written) => null);
    $id = $this->records['sofa']->id;

    $this->travel(1)->seconds();
    app(ChangeProductStockHandler::class)(new ChangeProductStock($id, 0));

    expect($this->indexedDocument($this->alias, $id)?->bool('in_stock'))->toBeFalse();
});

it('deletes the document when a product is removed', function (): void {
    app(SearchIndex::class)->rebuild(static fn (int $written) => null);
    $id = $this->records['echo']->id;

    app(RemoveProductHandler::class)(new RemoveProduct($id));

    expect($this->indexedDocument($this->alias, $id))->toBeNull();
});

it('re-syncs a brand\'s products when the brand is renamed', function (): void {
    app(SearchIndex::class)->rebuild(static fn (int $written) => null);

    $this->travel(1)->seconds();
    app(RenameBrandHandler::class)(new RenameBrand('altura', 'Altura Outdoor'));

    expect($this->indexedDocument($this->alias, $this->records['trail']->id)?->object('brand')->string('name'))->toBe('Altura Outdoor')
        ->and($this->indexedDocument($this->alias, $this->records['road']->id)?->object('brand')->string('name'))->toBe('Altura Outdoor');
});

it('also writes to the version being built while a rebuild runs', function (): void {
    app(SearchIndex::class)->rebuild(static fn (int $written) => null);
    $definition = app(ProductIndex::class);
    $building = app(IndexManager::class)->create($definition);
    app(IndexBuildRegistry::class)->start($definition, $building);
    $id = $this->records['kestrel']->id;

    $this->travel(1)->seconds();
    app(ChangeProductStockHandler::class)(new ChangeProductStock($id, 0));

    expect($this->indexedDocument($this->alias, $id)?->bool('in_stock'))->toBeFalse()
        ->and($this->indexedDocument($building, $id)?->bool('in_stock'))->toBeFalse();
});

it('leaves the alias free before the first rebuild', function (): void {
    app(SearchIndex::class)->sync([$this->records['sofa']->id]);

    expect(app(IndexManager::class)->versions(app(ProductIndex::class)))->toBe([])
        ->and(app(CatalogReader::class)->count())->toBe(6);

    app(SearchIndex::class)->rebuild(static fn (int $written) => null);

    expect(app(IndexManager::class)->indicesBehind($this->alias))->toHaveCount(1);
});

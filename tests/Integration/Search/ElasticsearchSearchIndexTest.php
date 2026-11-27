<?php

declare(strict_types=1);

use App\Search\Domain\Index\RebuildAlreadyRunning;
use App\Search\Domain\Index\SearchIndex;
use App\Search\Infrastructure\Elasticsearch\ProductIndex;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildRegistry;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexManager;
use Tests\Support\CatalogFixtures;
use Tests\Support\UsesElasticsearch;

uses(UsesElasticsearch::class);

beforeEach(function (): void {
    CatalogFixtures::seed();
    $this->index = app(SearchIndex::class);
    $this->manager = app(IndexManager::class);
    $this->definition = app(ProductIndex::class);
});

it('builds a version from the whole catalogue and serves it', function (): void {
    $written = 0;
    $report = $this->index->rebuild(static function (int $batch) use (&$written): void {
        $written += $batch;
    });

    $count = self::read($this->elasticsearch()->count(['index' => $this->definition->alias()]))->int('count');

    expect($written)->toBe(6)
        ->and($report->documents)->toBe(6)
        ->and($report->stale)->toBe(0)
        ->and($report->previous)->toBe([])
        ->and($this->manager->indicesBehind($this->definition->alias()))->toBe([$report->version])
        ->and($count)->toBe(6);
});

it('swaps to each new version and keeps one previous version', function (): void {
    $first = $this->index->rebuild(static fn (int $batch) => null);
    $second = $this->index->rebuild(static fn (int $batch) => null);
    $third = $this->index->rebuild(static fn (int $batch) => null);

    expect($third->previous)->toBe([$second->version])
        ->and($third->deleted)->toBe([$first->version])
        ->and($this->manager->versions($this->definition))->toBe([$second->version, $third->version]);
});

it('rolls back to the previous version', function (): void {
    $first = $this->index->rebuild(static fn (int $batch) => null);
    $this->index->rebuild(static fn (int $batch) => null);

    expect($this->index->rollback())->toBe($first->version)
        ->and($this->manager->indicesBehind($this->definition->alias()))->toBe([$first->version]);
});

it('refuses to start while another rebuild runs, without leaving an index behind', function (): void {
    app(IndexBuildRegistry::class)->start($this->definition, 'someone_else');

    expect(fn () => $this->index->rebuild(static fn (int $batch) => null))->toThrow(RebuildAlreadyRunning::class)
        ->and($this->manager->versions($this->definition))->toBe([]);

    $this->index->releaseRebuildLock();

    expect($this->index->rebuild(static fn (int $batch) => null)->documents)->toBe(6);
});

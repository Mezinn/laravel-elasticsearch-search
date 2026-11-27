<?php

declare(strict_types=1);

use App\Search\Infrastructure\Elasticsearch\ProductIndex;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildRegistry;
use Tests\Support\CatalogFixtures;
use Tests\Support\UsesElasticsearch;

uses(UsesElasticsearch::class);

beforeEach(function (): void {
    CatalogFixtures::seed();
});

it('rebuilds, rolls back and reports when there is nothing to roll back to', function (): void {
    $this->artisan('search:reindex')->expectsOutputToContain('Now serving')->assertSuccessful();
    $this->artisan('search:reindex', ['--rollback' => true])->assertFailed();

    $this->artisan('search:reindex')->assertSuccessful();
    $this->artisan('search:reindex', ['--rollback' => true])->expectsOutputToContain('Now serving')->assertSuccessful();
});

it('explains how to recover from a stale lock', function (): void {
    app(IndexBuildRegistry::class)->start(app(ProductIndex::class), 'someone_else');

    $this->artisan('search:reindex')->expectsOutputToContain('--unlock')->assertFailed();
    $this->artisan('search:reindex', ['--unlock' => true])->assertSuccessful();
    $this->artisan('search:reindex')->assertSuccessful();
});

it('builds only once with --if-missing', function (): void {
    $this->artisan('search:reindex', ['--if-missing' => true])->expectsOutputToContain('Now serving')->assertSuccessful();
    $this->artisan('search:reindex', ['--if-missing' => true])->expectsOutputToContain('nothing to do')->assertSuccessful();
});

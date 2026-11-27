<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildInProgress;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildRegistry;
use Tests\Support\TestIndex;

it('allows one build per alias at a time', function (): void {
    $registry = app(IndexBuildRegistry::class);
    $definition = new TestIndex('test_');

    $registry->start($definition, 'things_1');

    expect($registry->building($definition))->toBe('things_1')
        ->and(fn () => $registry->start($definition, 'things_2'))->toThrow(IndexBuildInProgress::class);

    $registry->finish($definition);

    expect($registry->building($definition))->toBeNull();
});

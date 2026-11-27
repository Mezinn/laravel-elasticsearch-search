<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Elasticsearch\Index\IndexManager;
use Tests\Support\TestIndex;
use Tests\Support\UsesElasticsearch;

uses(UsesElasticsearch::class);

beforeEach(function (): void {
    $this->manager = app(IndexManager::class);
    $this->definition = new TestIndex((string) config('elasticsearch.prefix'));
});

it('creates indices tuned for bulk loading and restores serving settings afterwards', function (): void {
    $index = $this->manager->create($this->definition);

    expect($index)->toStartWith($this->definition->alias().'_')
        ->and($this->indexSettings($index))->toBe(['refresh_interval' => '-1', 'number_of_replicas' => '0']);

    $this->manager->finishBulkLoad($this->definition, $index);

    expect($this->indexSettings($index))->toBe(['refresh_interval' => '1s', 'number_of_replicas' => '0']);
});

it('moves the alias atomically and reports where it pointed before', function (): void {
    $first = $this->manager->create($this->definition);
    $second = $this->manager->create($this->definition);

    expect($this->manager->exists($this->definition))->toBeFalse()
        ->and($this->manager->swapAlias($this->definition, $first))->toBe([])
        ->and($this->manager->swapAlias($this->definition, $second))->toBe([$first])
        ->and($this->manager->indicesBehind($this->definition->alias()))->toBe([$second]);
});

it('rolls back to the previous version', function (): void {
    $first = $this->manager->create($this->definition);
    $second = $this->manager->create($this->definition);
    $this->manager->swapAlias($this->definition, $second);

    expect($this->manager->rollback($this->definition))->toBe($first)
        ->and($this->manager->indicesBehind($this->definition->alias()))->toBe([$first])
        ->and($this->manager->rollback($this->definition))->toBeNull();
});

it('prunes old versions but keeps the live one, the newest spares and protected ones', function (): void {
    $versions = [];
    foreach (range(1, 4) as $ignored) {
        $versions[] = $this->manager->create($this->definition);
    }
    $this->manager->swapAlias($this->definition, $versions[2]);

    $deleted = $this->manager->prune($this->definition, keep: 1, protected: [$versions[3]]);

    expect($deleted)->toBe([$versions[0]])
        ->and($this->manager->versions($this->definition))->toBe([$versions[1], $versions[2], $versions[3]]);
});

it('treats a missing alias as no indices', function (): void {
    expect($this->manager->indicesBehind('nothing_here'))->toBe([]);
});

<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Elasticsearch\Index\BulkResponse;

it('separates writes, stale versions and real failures', function (): void {
    $response = BulkResponse::fromArray(['items' => [
        ['index' => ['_id' => '1', '_index' => 'p', 'status' => 201]],
        ['index' => ['_id' => '2', '_index' => 'p', 'status' => 409]],
        ['delete' => ['_id' => '3', '_index' => 'p', 'status' => 404]],
        ['index' => ['_id' => '4', '_index' => 'p', 'status' => 400]],
    ]]);

    expect($response->written)->toBe(2)
        ->and($response->stale)->toBe(1)
        ->and($response->failures)->toBe(['index 4 in p: HTTP 400'])
        ->and($response->failed())->toBeTrue();
});

it('adds up across batches', function (): void {
    $batch = BulkResponse::fromArray(['items' => [['index' => ['_id' => '1', '_index' => 'p', 'status' => 409]]]]);

    $total = BulkResponse::empty()->merge($batch)->merge($batch);

    expect($total->stale)->toBe(2)->and($total->failed())->toBeFalse();
});

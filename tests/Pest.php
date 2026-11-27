<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Integration', 'Feature');

/**
 * Round-trips a request body through JSON, so expectations compare plain arrays
 * the way Elasticsearch receives them (empty objects become empty arrays).
 *
 * @param array<string, mixed>|Node $body
 * @return array<string, mixed>
 */
function json(array|Node $body): array
{
    $array = is_array($body) ? $body : $body->toArray();

    return json_decode(json_encode($array, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), true, flags: JSON_THROW_ON_ERROR);
}

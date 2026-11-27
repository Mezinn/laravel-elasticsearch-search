<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl;

/**
 * A piece of an Elasticsearch request body.
 */
interface Node
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}

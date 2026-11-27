<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use stdClass;

final readonly class MatchAll implements Node
{
    public function toArray(): array
    {
        return ['match_all' => new stdClass];
    }
}

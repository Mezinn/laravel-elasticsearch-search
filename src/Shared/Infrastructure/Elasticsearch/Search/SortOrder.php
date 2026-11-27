<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Search;

enum SortOrder: string
{
    case Ascending = 'asc';
    case Descending = 'desc';
}

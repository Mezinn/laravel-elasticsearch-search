<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Query;

enum Operator: string
{
    case And = 'and';
    case Or = 'or';
}

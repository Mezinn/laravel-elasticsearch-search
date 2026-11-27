<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Score;

enum BoostMode: string
{
    case Multiply = 'multiply';
    case Replace = 'replace';
    case Sum = 'sum';
    case Avg = 'avg';
    case Max = 'max';
    case Min = 'min';
}

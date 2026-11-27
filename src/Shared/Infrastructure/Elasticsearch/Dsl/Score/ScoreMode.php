<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Score;

enum ScoreMode: string
{
    case Multiply = 'multiply';
    case Sum = 'sum';
    case Avg = 'avg';
    case First = 'first';
    case Max = 'max';
    case Min = 'min';
}

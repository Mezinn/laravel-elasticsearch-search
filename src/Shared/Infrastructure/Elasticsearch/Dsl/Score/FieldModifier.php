<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Dsl\Score;

enum FieldModifier: string
{
    case None = 'none';
    case Log = 'log';
    case Log1p = 'log1p';
    case Log2p = 'log2p';
    case Ln = 'ln';
    case Ln1p = 'ln1p';
    case Ln2p = 'ln2p';
    case Square = 'square';
    case Sqrt = 'sqrt';
    case Reciprocal = 'reciprocal';
}

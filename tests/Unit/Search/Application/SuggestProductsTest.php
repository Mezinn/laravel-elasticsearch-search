<?php

declare(strict_types=1);

use App\Search\Application\SuggestProducts\SuggestProducts;
use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Locale;

it('needs a prefix of sensible length and a bounded limit', function (string $prefix, int $limit): void {
    new SuggestProducts($prefix, Locale::English, $limit);
})->with([
    'too short' => ['a', 8],
    'blank' => ['   ', 8],
    'too long' => [str_repeat('a', 101), 8],
    'too many' => ['sofa', 21],
])->throws(InvalidValue::class);

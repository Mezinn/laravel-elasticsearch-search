<?php

declare(strict_types=1);

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Slug;

it('accepts lowercase dash-separated words', function (string $value): void {
    expect(Slug::fromString($value)->value())->toBe($value);
})->with(['nordvik', 'kestrel-audio', 't-shirts', 'tv2']);

it('rejects anything else', function (string $value): void {
    Slug::fromString($value);
})->with(['', 'Nordvik', 'kestrel audio', '-sofa', 'sofa-', 'a--b', '<script>'])->throws(InvalidValue::class);

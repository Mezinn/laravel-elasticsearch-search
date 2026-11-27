<?php

declare(strict_types=1);

use App\Search\Domain\Criteria\FacetSelection;
use App\Search\Domain\Criteria\Page;
use App\Search\Domain\Criteria\PriceRange;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\Criteria\Sort;
use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Locale;
use App\Shared\Domain\Money;

it('defaults to browsing the first page by relevance', function (): void {
    $criteria = SearchCriteria::create();

    expect($criteria->text())->toBeNull()
        ->and($criteria->locale())->toBe(Locale::English)
        ->and($criteria->sort())->toBe(Sort::Relevance)
        ->and($criteria->page()->number())->toBe(1)
        ->and($criteria->page()->size())->toBe(24)
        ->and($criteria->price())->toBeNull()
        ->and($criteria->selection()->brands())->toBe([]);
});

it('trims the text and treats blank text as no text', function (): void {
    expect(SearchCriteria::create(text: '  sofa  ')->text())->toBe('sofa')
        ->and(SearchCriteria::create(text: '   ')->text())->toBeNull();
});

it('rejects overly long text', function (): void {
    SearchCriteria::create(text: str_repeat('a', 201));
})->throws(InvalidValue::class);

it('de-duplicates facet values and validates them as slugs', function (): void {
    expect(FacetSelection::of(brands: ['nordvik', 'nordvik', 'altura'])->brands())->toBe(['nordvik', 'altura']);
});

it('rejects invalid facet values', function (): void {
    FacetSelection::of(colors: ['<script>']);
})->throws(InvalidValue::class);

it('allows open-ended price ranges but not inverted ones', function (): void {
    expect(PriceRange::between(null, null))->toBeNull()
        ->and(PriceRange::between(Money::fromCents(5000), null)?->min()?->cents())->toBe(5000)
        ->and(fn () => PriceRange::between(Money::fromCents(100), Money::fromCents(50)))->toThrow(InvalidValue::class);
});

it('keeps pages within the reachable results', function (int $number, int $size): void {
    Page::of($number, $size);
})->with([
    'page zero' => [0, 24],
    'empty page' => [1, 0],
    'page too large' => [1, 101],
    'past the reachable results' => [101, 100],
])->throws(InvalidValue::class);

it('maps sorts to their public names', function (): void {
    expect(Sort::values())->toBe(['relevance', 'price_asc', 'price_desc', 'newest', 'rating'])
        ->and(Sort::from('price_desc'))->toBe(Sort::PriceDescending);
});

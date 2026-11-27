<?php

declare(strict_types=1);

use App\Search\Application\SearchProducts\SearchProducts;
use App\Search\Application\SearchProducts\SearchProductsHandler;
use App\Search\Application\SuggestProducts\SuggestProducts;
use App\Search\Application\SuggestProducts\SuggestProductsHandler;
use App\Search\Domain\Criteria\FacetSelection;
use App\Search\Domain\Criteria\Page;
use App\Search\Domain\Criteria\PriceRange;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\Criteria\Sort;
use App\Search\Domain\Index\SearchIndex;
use App\Search\Domain\Result\Facet;
use App\Search\Domain\Result\FacetName;
use App\Search\Domain\Result\FacetValue;
use App\Search\Domain\Result\ProductHit;
use App\Search\Domain\Result\SearchResult;
use App\Shared\Domain\Locale;
use App\Shared\Domain\Money;
use Tests\Support\CatalogFixtures;
use Tests\Support\UsesElasticsearch;

uses(UsesElasticsearch::class);

beforeEach(function (): void {
    CatalogFixtures::seed();
    app(SearchIndex::class)->rebuild(static fn (int $written) => null);
});

function search(mixed ...$criteria): SearchResult
{
    return app(SearchProductsHandler::class)(new SearchProducts(SearchCriteria::create(...$criteria)));
}

/**
 * @return list<string>
 */
function skus(SearchResult $result): array
{
    return array_map(static fn (ProductHit $hit): string => $hit->sku, $result->products);
}

/**
 * @return array<string, FacetValue>
 */
function facet(SearchResult $result, FacetName $name): array
{
    $facet = array_values(array_filter($result->facets, static fn (Facet $f): bool => $f->name === $name))[0];

    return array_column(array_map(static fn (FacetValue $v): array => [$v->value, $v], $facet->values), 1, 0);
}

it('finds products by name and highlights the match', function (): void {
    $result = search(text: 'wireless headphones');

    expect(skus($result)[0])->toBe('KES-0000001')
        ->and($result->products[0]->highlightedName)->toBe('Kestrel Audio Aero <mark>Wireless Headphones</mark>, Black')
        ->and($result->fuzzy)->toBeFalse();
});

it('falls back to typo-tolerant matching when nothing matches as typed', function (): void {
    $result = search(text: 'wireles hedphones');

    expect(skus($result))->toContain('KES-0000001')->and($result->fuzzy)->toBeTrue();
});

it('expands synonyms at search time', function (string $text, string $sku): void {
    expect(skus(search(text: $text)))->toContain($sku);
})->with([
    'headset finds headphones' => ['headset', 'KES-0000001'],
    'earphones finds headphones' => ['earphones', 'NOR-0000002'],
    'couch finds sofas' => ['couch', 'NOR-0000006'],
]);

it('splits German compounds', function (): void {
    // Neither name contains "Schuhe" on its own: they are "Traillaufschuhe" and "Straßenlaufschuhe".
    expect(skus(search(text: 'schuhe', locale: Locale::German)))->toContain('ALT-0000004', 'ALT-0000005');
});

it('normalises German umlauts', function (): void {
    expect(skus(search(text: 'kopfhorer', locale: Locale::German)))->toContain('KES-0000001', 'NOR-0000002');
});

it('matches Polish with and without diacritics', function (): void {
    expect(skus(search(text: 'słuchawki', locale: Locale::Polish)))->toContain('KES-0000001')
        ->and(skus(search(text: 'sluchawki', locale: Locale::Polish)))->toContain('KES-0000001');
});

it('puts an exact SKU match first', function (): void {
    expect(skus(search(text: 'nor-0000003'))[0])->toBe('NOR-0000003');
});

it('keeps unselected brands in the brand facet while narrowing the others', function (): void {
    $result = search(text: 'headphones', selection: FacetSelection::of(brands: ['nordvik']));
    $brands = facet($result, FacetName::Brand);
    $colors = facet($result, FacetName::Color);

    expect(skus($result))->each->toStartWith('NOR-')
        ->and($brands['nordvik']->selected)->toBeTrue()
        ->and($brands['nordvik']->label)->toBe('Nordvik')
        ->and($brands['kestrel-audio']->count)->toBe(1)
        ->and(array_map(static fn (FacetValue $v): int => $v->count, $colors))->toBe(['black' => 1, 'white' => 1]);
});

it('filters by price and stock', function (): void {
    $result = search(
        selection: FacetSelection::of(categories: ['headphones']),
        price: PriceRange::between(Money::fromCents(5000), Money::fromCents(20000)),
        inStockOnly: true,
    );

    expect(skus($result))->toEqualCanonicalizing(['KES-0000001', 'NOR-0000003']);
});

it('labels facets in the requested language', function (): void {
    $result = search(locale: Locale::German);

    expect(facet($result, FacetName::Category)['running-shoes']->label)->toBe('Laufschuhe')
        ->and(facet($result, FacetName::Color)['black']->label)->toBe('Schwarz')
        ->and(facet($result, FacetName::Price)['25-50']->label)->toBe('€25–50');
});

it('sorts by price', function (): void {
    $prices = array_map(static fn (ProductHit $hit): int => $hit->price->cents(), search(sort: Sort::PriceDescending)->products);

    expect($prices)->toBe([129999, 24999, 12999, 9999, 8999, 5999]);
});

it('ranks in-stock products above a better-selling out-of-stock one when browsing', function (): void {
    $skus = skus(search(selection: FacetSelection::of(categories: ['headphones'])));

    expect(array_search('KES-0000001', $skus, true))->toBeLessThan(array_search('NOR-0000002', $skus, true));
});

it('pages through results', function (): void {
    $result = search(sort: Sort::PriceAscending, page: Page::of(2, 4));

    expect($result->total)->toBe(6)->and($result->totalIsExact)->toBeTrue()->and($result->products)->toHaveCount(2);
});

it('suggests products, brands and categories while typing', function (): void {
    $suggest = app(SuggestProductsHandler::class);

    $english = $suggest(new SuggestProducts('nord', Locale::English));
    $german = $suggest(new SuggestProducts('kopfh', Locale::German));

    expect(array_map(static fn ($p): string => $p->name, $english->products))->each->toStartWith('Nordvik')
        ->and($english->brands[0]->value)->toBe('nordvik')
        ->and($english->brands[0]->count)->toBe(3)
        ->and(array_map(static fn ($p): string => $p->name, $german->products))->toContain('Kestrel Audio Aero Kabellose Kopfhörer, Schwarz');
});

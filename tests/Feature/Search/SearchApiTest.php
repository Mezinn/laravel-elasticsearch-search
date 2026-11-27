<?php

declare(strict_types=1);

use App\Search\Domain\Index\SearchIndex;
use Tests\Support\CatalogFixtures;
use Tests\Support\UsesElasticsearch;

uses(UsesElasticsearch::class);

beforeEach(function (): void {
    CatalogFixtures::seed();
    app(SearchIndex::class)->rebuild(static fn (int $written) => null);
});

it('returns products, facets and meta', function (): void {
    $response = $this->getJson('/api/search?q=kopfhorer&locale=de&brand[]=nordvik&price_max=300')->assertOk();

    $response->assertJsonPath('data.0.sku', 'NOR-0000002')
        ->assertJsonPath('data.0.name', 'Nordvik Pulse Kopfhörer mit Geräuschunterdrückung, Weiß')
        ->assertJsonPath('data.0.category', ['slug' => 'headphones', 'name' => 'Kopfhörer'])
        ->assertJsonPath('data.0.price', 249.99)
        ->assertJsonPath('data.0.currency', 'EUR')
        ->assertJsonPath('data.0.in_stock', false)
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.fuzzy', false)
        ->assertJsonStructure([
            'data' => [['id', 'sku', 'name', 'name_highlighted', 'brand', 'category', 'color', 'material', 'price', 'stock', 'rating', 'review_count', 'score']],
            'facets' => ['department', 'category', 'brand', 'price', 'color', 'material'],
            'meta' => ['total', 'total_is_exact', 'page', 'per_page', 'fuzzy', 'took_ms', 'server_ms'],
        ]);

    expect(collect($response->json('facets.brand'))->firstWhere('value', 'nordvik'))
        ->toBe(['value' => 'nordvik', 'label' => 'Nordvik', 'count' => 2, 'selected' => true])
        ->and(collect($response->json('facets.price'))->firstWhere('value', '250-500'))
        ->toMatchArray(['label' => '€250–500', 'from' => 250.0, 'to' => 500.0]);
});

it('says when the results come from the typo-tolerant pass', function (): void {
    $this->getJson('/api/search?q=wireles+hedphones')->assertOk()->assertJsonPath('meta.fuzzy', true);
});

it('shows the Elasticsearch request in debug mode only', function (): void {
    config(['app.debug' => true]);
    $this->getJson('/api/search?q=sofa&debug=1')->assertJsonStructure(['debug' => ['request' => ['query', 'aggs']]]);

    config(['app.debug' => false]);
    $this->getJson('/api/search?q=sofa&debug=1')->assertJsonMissingPath('debug');
});

it('suggests while typing', function (): void {
    $this->getJson('/api/autocomplete?q=nord&limit=3')
        ->assertOk()
        ->assertJsonCount(3, 'products')
        ->assertJsonPath('brands.0', ['value' => 'nordvik', 'label' => 'Nordvik', 'count' => 3, 'selected' => false])
        ->assertJsonStructure(['products' => [['id', 'name', 'brand', 'price']], 'categories', 'took_ms']);
});

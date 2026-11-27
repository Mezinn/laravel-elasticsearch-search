<?php

declare(strict_types=1);

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;

it('rejects bad input with 422 and field errors', function (string $query, string $field): void {
    $this->getJson('/api/search?'.$query)->assertUnprocessable()->assertJsonValidationErrorFor($field);
})->with([
    'unknown locale' => ['locale=fr', 'locale'],
    'unknown sort' => ['sort=cheapest', 'sort'],
    'negative price' => ['price_min=-1', 'price_min'],
    'min above max' => ['price_min=100&price_max=10', 'price_min'],
    'page too large' => ['per_page=500', 'per_page'],
    'past the reachable results' => ['per_page=100&page=101', 'page'],
    'not a slug' => ['brand[]=<script>', 'brand.0'],
    'text too long' => ['q='.str_repeat('a', 201), 'q'],
]);

it('needs at least two characters to suggest', function (): void {
    $this->getJson('/api/autocomplete?q=a')->assertUnprocessable()->assertJsonValidationErrorFor('q');
});

it('answers 503 with Retry-After when Elasticsearch is unreachable', function (): void {
    $this->app->instance(Client::class, ClientBuilder::create()->setHosts(['http://127.0.0.1:1'])->setRetries(0)->build());

    $this->getJson('/api/search?q=sofa')
        ->assertServiceUnavailable()
        ->assertHeader('Retry-After', '5')
        ->assertExactJson(['message' => 'Search is temporarily unavailable.']);
});

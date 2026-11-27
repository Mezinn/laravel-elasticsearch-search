<?php

declare(strict_types=1);

use App\Search\Domain\Index\SearchIndex;
use Illuminate\Support\Facades\Http;
use Tests\Support\CatalogFixtures;
use Tests\Support\UsesElasticsearch;

uses(UsesElasticsearch::class);

beforeEach(function (): void {
    CatalogFixtures::seed();
    app(SearchIndex::class)->rebuild(static fn (int $written) => null);
});

it('measures every scenario and writes a Markdown table', function (): void {
    Http::fake(['*' => Http::response(['data' => []])]);
    $output = tempnam(sys_get_temp_dir(), 'bench');

    $this->artisan('search:benchmark', ['--iterations' => 3, '--warmup' => 1, '--http' => 'http://nginx', '--output' => $output])
        ->expectsOutputToContain('Typo ("hedphones")')
        ->assertSuccessful();

    $markdown = (string) file_get_contents($output);

    expect(explode("\n", trim($markdown)))->toHaveCount(9)
        ->and($markdown)->toContain('| Scenario | ES p50 | ES p95 | Service p50 | Service p95 | Service p99 | HTTP p50 | HTTP p95 | HTTP p99 |');
    Http::assertSentCount(28);
});

<?php

declare(strict_types=1);

use App\Search\Domain\Result\FacetName;
use App\Search\Infrastructure\Elasticsearch\FacetLabels;
use App\Shared\Domain\Locale;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Support\Facades\Event;
use Tests\Support\CatalogFixtures;

beforeEach(function (): void {
    CatalogFixtures::seed();
});

it('labels values per locale', function (): void {
    $labels = app(FacetLabels::class);

    expect($labels->label(FacetName::Brand, 'kestrel-audio', Locale::English))->toBe('Kestrel Audio')
        ->and($labels->label(FacetName::Category, 'running-shoes', Locale::German))->toBe('Laufschuhe')
        ->and($labels->label(FacetName::Color, 'black', Locale::Polish))->toBe('Czarny')
        ->and($labels->label(FacetName::Brand, 'unknown', Locale::English))->toBe('Unknown');
});

it('reads the cache once per instance, not once per label', function (): void {
    $labels = app(FacetLabels::class);
    $reads = 0;
    Event::listen([CacheHit::class, CacheMissed::class], static function () use (&$reads): void {
        $reads++;
    });

    foreach (range(1, 20) as $ignored) {
        $labels->label(FacetName::Brand, 'nordvik', Locale::English);
        $labels->label(FacetName::Category, 'sofas', Locale::English);
    }

    expect($reads)->toBe(2);
});

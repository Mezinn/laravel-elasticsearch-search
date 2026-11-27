<?php

declare(strict_types=1);

use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Search\Infrastructure\Catalog\ProductSnapshot;
use Tests\Support\CatalogFixtures;

beforeEach(function (): void {
    $this->records = CatalogFixtures::seed();
    $this->reader = app(CatalogReader::class);
});

it('reads a product with its brand, category and department', function (): void {
    [$snapshot] = $this->reader->snapshots([$this->records['trail']->id]);

    expect($snapshot)->toBeInstanceOf(ProductSnapshot::class)
        ->and($snapshot->sku)->toBe('ALT-0000004')
        ->and($snapshot->brandName)->toBe('Altura')
        ->and($snapshot->categorySlug)->toBe('running-shoes')
        ->and($snapshot->categoryName['de'])->toBe('Laufschuhe')
        ->and($snapshot->departmentSlug)->toBe('shoes')
        ->and($snapshot->color)->toBe('blue')
        ->and($snapshot->rating)->toBe(4.2);
});

it('versions snapshots by updated_at so a later change has a higher version', function (): void {
    $record = $this->records['sofa'];
    [$before] = $this->reader->snapshots([$record->id]);

    $this->travel(1)->seconds();
    $record->update(['stock' => 0]);
    [$after] = $this->reader->snapshots([$record->id]);

    expect($after->version)->toBeGreaterThan($before->version);
});

it('walks the whole catalogue in chunks', function (): void {
    $chunks = iterator_to_array($this->reader->chunks(4), preserve_keys: false);

    expect(array_map(count(...), $chunks))->toBe([4, 2])
        ->and($this->reader->count())->toBe(6)
        ->and($this->reader->snapshots([]))->toBe([]);
});

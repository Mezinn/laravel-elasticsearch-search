<?php

declare(strict_types=1);

use App\Catalog\Infrastructure\Persistence\ProductRecord;

it('generates a catalogue from the console', function (): void {
    $this->artisan('catalog:generate', ['--count' => 300])->assertSuccessful();
    $this->artisan('catalog:generate', ['--count' => 200, '--fresh' => true])->assertSuccessful();

    expect(ProductRecord::query()->count())->toBe(200);
});

it('rejects a non-positive count', function (): void {
    $this->artisan('catalog:generate', ['--count' => 0])->assertFailed();
});

it('leaves an existing catalogue alone with --if-empty', function (): void {
    $this->artisan('catalog:generate', ['--count' => 100])->assertSuccessful();
    $this->artisan('catalog:generate', ['--count' => 100, '--if-empty' => true])->assertSuccessful();

    expect(ProductRecord::query()->count())->toBe(100);
});

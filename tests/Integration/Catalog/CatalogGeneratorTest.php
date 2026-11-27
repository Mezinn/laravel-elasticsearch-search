<?php

declare(strict_types=1);

use App\Catalog\Infrastructure\Generator\CatalogGenerator;
use App\Catalog\Infrastructure\Generator\CatalogVocabulary;
use App\Catalog\Infrastructure\Persistence\BrandRecord;
use App\Catalog\Infrastructure\Persistence\CategoryRecord;
use App\Catalog\Infrastructure\Persistence\ProductRecord;
use App\Shared\Domain\LocalizedText;

beforeEach(function (): void {
    $this->generator = app(CatalogGenerator::class);
    $this->generator->seedTaxonomy();
});

it('creates the taxonomy idempotently', function (): void {
    $this->generator->seedTaxonomy();

    $departments = count(CatalogVocabulary::departments());
    $leaves = array_sum(array_map(static fn (array $d): int => count($d['categories']), CatalogVocabulary::departments()));

    expect(BrandRecord::query()->count())->toBe(count(CatalogVocabulary::brands()))
        ->and(CategoryRecord::query()->whereNull('parent_id')->count())->toBe($departments)
        ->and(CategoryRecord::query()->whereNotNull('parent_id')->count())->toBe($leaves);
});

it('generates the requested number of valid products in batches', function (): void {
    $batches = [];

    $this->generator->generate(2_500, 7, static function (int $written) use (&$batches): void {
        $batches[] = $written;
    });

    expect(ProductRecord::query()->count())->toBe(2_500)
        ->and($batches)->toBe([1000, 1000, 500]);

    ProductRecord::query()->each(static function (ProductRecord $product): void {
        LocalizedText::fromArray($product->name);
        LocalizedText::fromArray($product->description);

        expect($product->price_cents % 100)->toBe(99)
            ->and($product->stock)->toBeGreaterThanOrEqual(0)
            ->and($product->specs)->toHaveKeys(['color', 'material']);
    });
});

it('is reproducible for a given seed', function (): void {
    $this->generator->generate(50, 42, static fn (int $written) => null);
    $first = ProductRecord::query()->orderBy('id')->pluck('name')->all();

    ProductRecord::query()->delete();
    $this->generator->generate(50, 42, static fn (int $written) => null);

    expect(ProductRecord::query()->orderBy('id')->pluck('name')->all())->toBe($first);
});

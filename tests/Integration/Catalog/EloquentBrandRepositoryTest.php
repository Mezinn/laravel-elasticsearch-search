<?php

declare(strict_types=1);

use App\Catalog\Domain\Brand\BrandNotFound;
use App\Catalog\Domain\Brand\BrandRepository;
use App\Catalog\Infrastructure\Persistence\BrandRecord;
use App\Shared\Domain\Slug;
use Tests\Support\CatalogFixtures;

beforeEach(function (): void {
    CatalogFixtures::seed();
    $this->repository = app(BrandRepository::class);
});

it('loads a brand by slug and persists a rename', function (): void {
    $brand = $this->repository->getBySlug(Slug::fromString('altura'));

    $brand->rename('Altura Outdoor');
    $this->repository->save($brand);

    expect(BrandRecord::query()->where('slug', 'altura')->value('name'))->toBe('Altura Outdoor');
});

it('fails loudly for an unknown slug', function (): void {
    $this->repository->getBySlug(Slug::fromString('nobody'));
})->throws(BrandNotFound::class);

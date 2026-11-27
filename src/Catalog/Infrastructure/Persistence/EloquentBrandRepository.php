<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Persistence;

use App\Catalog\Domain\Brand\Brand;
use App\Catalog\Domain\Brand\BrandId;
use App\Catalog\Domain\Brand\BrandNotFound;
use App\Catalog\Domain\Brand\BrandRepository;
use App\Shared\Domain\Slug;

final readonly class EloquentBrandRepository implements BrandRepository
{
    public function getBySlug(Slug $slug): Brand
    {
        $record = BrandRecord::query()->where('slug', $slug->value())->first();

        if (! $record instanceof BrandRecord) {
            throw BrandNotFound::withSlug($slug);
        }

        return Brand::reconstitute(BrandId::fromInt($record->id), Slug::fromString($record->slug), $record->name);
    }

    public function save(Brand $brand): void
    {
        BrandRecord::query()->whereKey($brand->id()->value())->firstOrFail()->update([
            'name' => $brand->name(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Catalog\Domain\Brand\Brand;
use App\Catalog\Domain\Brand\BrandNotFound;
use App\Catalog\Domain\Brand\BrandRepository;
use App\Shared\Domain\Slug;

final class InMemoryBrandRepository implements BrandRepository
{
    /** @var array<string, Brand> */
    public array $brands = [];

    public function __construct(Brand ...$brands)
    {
        foreach ($brands as $brand) {
            $this->brands[$brand->slug()->value()] = $brand;
        }
    }

    public function getBySlug(Slug $slug): Brand
    {
        return $this->brands[$slug->value()] ?? throw BrandNotFound::withSlug($slug);
    }

    public function save(Brand $brand): void
    {
        $this->brands[$brand->slug()->value()] = $brand;
    }
}

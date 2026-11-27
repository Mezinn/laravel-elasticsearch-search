<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Laravel;

use App\Catalog\Domain\Brand\BrandRepository;
use App\Catalog\Domain\Product\ProductRepository;
use App\Catalog\Infrastructure\Persistence\EloquentBrandRepository;
use App\Catalog\Infrastructure\Persistence\EloquentProductRepository;
use Illuminate\Support\ServiceProvider;

final class CatalogServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $singletons = [
        ProductRepository::class => EloquentProductRepository::class,
        BrandRepository::class => EloquentBrandRepository::class,
    ];
}

<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Laravel;

use App\Catalog\Domain\Brand\BrandRepository;
use App\Catalog\Domain\Product\ProductRepository;
use App\Catalog\Infrastructure\Console\ChangeProductPriceCommand;
use App\Catalog\Infrastructure\Console\ChangeProductStockCommand;
use App\Catalog\Infrastructure\Console\GenerateCatalogCommand;
use App\Catalog\Infrastructure\Console\RemoveProductCommand;
use App\Catalog\Infrastructure\Console\RenameBrandCommand;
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

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ChangeProductPriceCommand::class,
                ChangeProductStockCommand::class,
                GenerateCatalogCommand::class,
                RemoveProductCommand::class,
                RenameBrandCommand::class,
            ]);
        }
    }
}

<?php

declare(strict_types=1);

use App\Catalog\Infrastructure\Laravel\CatalogServiceProvider;
use App\Search\Infrastructure\Laravel\SearchServiceProvider;
use App\Shared\Infrastructure\Laravel\SharedServiceProvider;

return [
    SharedServiceProvider::class,
    CatalogServiceProvider::class,
    SearchServiceProvider::class,
];

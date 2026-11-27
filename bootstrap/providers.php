<?php

declare(strict_types=1);

use App\Catalog\Infrastructure\Laravel\CatalogServiceProvider;
use App\Shared\Infrastructure\Laravel\SharedServiceProvider;

return [
    SharedServiceProvider::class,
    CatalogServiceProvider::class,
];

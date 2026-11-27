<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Laravel;

use App\Search\Infrastructure\Elasticsearch\ProductIndex;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Not a singleton: tests change the index prefix per test.
        $this->app->bind(ProductIndex::class, static function (Application $app): ProductIndex {
            $config = new SearchConfig($app->make(Repository::class));

            return new ProductIndex(
                alias: $config->string('elasticsearch.prefix').$config->string('search.products.alias'),
                shards: $config->int('search.products.shards'),
                replicas: $config->int('search.products.replicas'),
                synonyms: $config->stringListMap('search.synonyms'),
                germanCompoundWords: $config->stringList('search.german_compound_words'),
            );
        });
    }
}

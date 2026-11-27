<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Laravel;

use App\Search\Domain\Index\SearchIndex;
use App\Search\Domain\ProductSearchEngine;
use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Search\Infrastructure\Console\ReindexCommand;
use App\Search\Infrastructure\Elasticsearch\ElasticsearchProductSearchEngine;
use App\Search\Infrastructure\Elasticsearch\ElasticsearchSearchIndex;
use App\Search\Infrastructure\Elasticsearch\ProductDocumentWriter;
use App\Search\Infrastructure\Elasticsearch\ProductIndex;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildRegistry;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexManager;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bindings, not singletons: tests change the index prefix per test.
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

        $this->app->bind(SearchIndex::class, static function (Application $app): SearchIndex {
            $config = new SearchConfig($app->make(Repository::class));

            return new ElasticsearchSearchIndex(
                writer: $app->make(ProductDocumentWriter::class),
                indices: $app->make(IndexManager::class),
                builds: $app->make(IndexBuildRegistry::class),
                definition: $app->make(ProductIndex::class),
                catalog: $app->make(CatalogReader::class),
                batchSize: max(1, $config->int('search.products.batch_size')),
                keepPrevious: max(0, $config->int('search.products.keep_previous')),
            );
        });

        $this->app->bind(ProductSearchEngine::class, ElasticsearchProductSearchEngine::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ReindexCommand::class]);
        }
    }
}

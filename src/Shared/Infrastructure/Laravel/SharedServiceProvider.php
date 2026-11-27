<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Laravel;

use App\Shared\Application\EventBus;
use App\Shared\Infrastructure\Bus\LaravelEventBus;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolved per use: tests swap the transactions manager for a test-aware one.
        $this->app->bind(EventBus::class, static fn (Application $app): EventBus => new LaravelEventBus(
            $app->make(Dispatcher::class),
            $app->make('db.transactions'),
        ));

        $this->app->singleton(Client::class, static function (Application $app): Client {
            $hosts = $app->make(Repository::class)->get('elasticsearch.hosts');

            return ClientBuilder::create()
                ->setHosts(is_array($hosts) ? array_values(array_filter($hosts, is_string(...))) : [])
                ->setRetries(2)
                ->build();
        });
    }
}

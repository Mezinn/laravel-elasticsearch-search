<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Shared\Infrastructure\Elasticsearch\Search\Payload;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Response\Elasticsearch;
use Illuminate\Support\Str;
use LogicException;
use Throwable;

/**
 * Runs a test against a real Elasticsearch under its own random index prefix, so tests never
 * see each other's data or the demo index. Without a reachable node the test is skipped,
 * unless SEARCH_TESTS_REQUIRE_ES is set (CI), in which case it fails.
 */
trait UsesElasticsearch
{
    private string $indexPrefix = '';

    protected function setUpUsesElasticsearch(): void
    {
        if (! $this->elasticsearchIsUp()) {
            if (getenv('SEARCH_TESTS_REQUIRE_ES') !== false) {
                $this->fail('Elasticsearch is not reachable.');
            }

            $this->markTestSkipped('Elasticsearch is not reachable.');
        }

        $this->indexPrefix = 'test_'.Str::lower(Str::random(8)).'_';
        config(['elasticsearch.prefix' => $this->indexPrefix]);
    }

    protected function tearDownUsesElasticsearch(): void
    {
        if ($this->indexPrefix === '') {
            return;
        }

        // Elasticsearch 8 refuses wildcard deletes (action.destructive_requires_name), so list first.
        $indices = $this->elasticsearch()->cat()->indices(['index' => $this->indexPrefix.'*', 'format' => 'json', 'h' => 'index']);
        $names = array_map(static fn (Payload $row): string => $row->string('index'), self::read($indices)->items());

        if ($names !== []) {
            $this->elasticsearch()->indices()->delete(['index' => implode(',', $names)]);
        }
    }

    protected function elasticsearch(): Client
    {
        return $this->app->make(Client::class);
    }

    protected function refreshIndices(): void
    {
        $this->elasticsearch()->indices()->refresh(['index' => $this->indexPrefix.'*']);
    }

    /**
     * The stored source of a document, or null if the index doesn't have it.
     */
    protected function indexedDocument(string $index, int $id): ?Payload
    {
        $this->refreshIndices();
        $response = $this->elasticsearch()->search(['index' => $index, 'body' => ['query' => ['ids' => ['values' => [(string) $id]]]]]);
        $hits = self::read($response)->object('hits')->objects('hits');

        return $hits === [] ? null : $hits[0]->object('_source');
    }

    /**
     * @return array<string, mixed>
     */
    protected function indexSettings(string $index): array
    {
        $settings = self::read($this->elasticsearch()->indices()->getSettings(['index' => $index]))
            ->object($index)->object('settings')->object('index');

        return ['refresh_interval' => $settings->nullableString('refresh_interval'), 'number_of_replicas' => $settings->string('number_of_replicas')];
    }

    protected static function read(mixed $response): Payload
    {
        if (! $response instanceof Elasticsearch) {
            throw new LogicException('Expected a synchronous response.');
        }

        return Payload::of($response->asArray());
    }

    private function elasticsearchIsUp(): bool
    {
        try {
            $response = $this->elasticsearch()->ping();

            return $response instanceof Elasticsearch && $response->asBool();
        } catch (Throwable) {
            return false;
        }
    }
}

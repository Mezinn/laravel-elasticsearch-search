<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Index;

use App\Shared\Infrastructure\Elasticsearch\Search\Payload;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Elastic\Elasticsearch\Response\Elasticsearch;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Versioned indices behind an alias.
 *
 * A rebuild never touches the live index: it fills a new "{alias}_{timestamp}" index and then
 * moves the alias in one atomic _aliases call, so readers see either the old index or the new
 * one, never a half-built one.
 */
final readonly class IndexManager
{
    public function __construct(private Client $client) {}

    /**
     * Creates an empty index tuned for bulk loading: no refresh, no replicas.
     */
    public function create(IndexDefinition $definition): string
    {
        $name = $definition->alias().'_'.Carbon::now()->format('Ymd_His_v');

        $this->client->indices()->create([
            'index' => $name,
            'body' => [
                'settings' => [...$definition->settings(), 'refresh_interval' => '-1', 'number_of_replicas' => 0],
                'mappings' => $definition->mappings(),
            ],
        ]);

        return $name;
    }

    /**
     * Restores serving settings, makes the documents searchable and waits for the index to be healthy.
     */
    public function finishBulkLoad(IndexDefinition $definition, string $index): void
    {
        $this->client->indices()->putSettings([
            'index' => $index,
            'body' => ['index' => ['refresh_interval' => '1s', 'number_of_replicas' => $definition->replicas()]],
        ]);
        $this->client->indices()->refresh(['index' => $index]);
        // Fewer segments make the first queries against the new index noticeably faster.
        $this->client->indices()->forcemerge(['index' => $index, 'max_num_segments' => 5]);
        $this->client->cluster()->health([
            'index' => $index,
            'wait_for_status' => $definition->replicas() > 0 ? 'green' : 'yellow',
            'timeout' => '60s',
        ]);
    }

    /**
     * Points the alias at $index and away from everything else in one atomic call.
     *
     * @return list<string> the indices the alias pointed at before
     */
    public function swapAlias(IndexDefinition $definition, string $index): array
    {
        $alias = $definition->alias();
        $previous = $this->indicesBehind($alias);

        $actions = array_map(static fn (string $old): array => ['remove' => ['index' => $old, 'alias' => $alias]], $previous);
        $actions[] = ['add' => ['index' => $index, 'alias' => $alias, 'is_write_index' => true]];

        $this->client->indices()->updateAliases(['body' => ['actions' => $actions]]);

        return array_values(array_diff($previous, [$index]));
    }

    /**
     * Swaps the alias back to the newest older version, if one is left.
     */
    public function rollback(IndexDefinition $definition): ?string
    {
        $live = $this->indicesBehind($definition->alias())[0] ?? null;
        $older = array_values(array_filter(
            $this->versions($definition),
            static fn (string $index): bool => $live === null || strcmp($index, $live) < 0,
        ));

        $target = $older[count($older) - 1] ?? null;

        if ($target !== null) {
            $this->swapAlias($definition, $target);
        }

        return $target;
    }

    /**
     * Deletes old versions, keeping the newest $keep that are not live and not in $protected.
     *
     * @param list<string> $protected
     * @return list<string> the deleted indices
     */
    public function prune(IndexDefinition $definition, int $keep, array $protected = []): array
    {
        $exempt = [...$this->indicesBehind($definition->alias()), ...$protected];
        $candidates = array_values(array_diff($this->versions($definition), $exempt));
        $doomed = array_slice(array_reverse($candidates), $keep);

        foreach ($doomed as $index) {
            $this->delete($index);
        }

        return $doomed;
    }

    public function delete(string $index): void
    {
        $this->client->indices()->delete(['index' => $index]);
    }

    public function exists(IndexDefinition $definition): bool
    {
        return $this->indicesBehind($definition->alias()) !== [];
    }

    /**
     * @return list<string>
     */
    public function indicesBehind(string $alias): array
    {
        try {
            $response = $this->client->indices()->getAlias(['name' => $alias]);
        } catch (ClientResponseException $e) {
            if ($e->getCode() === 404) {
                return [];
            }

            throw $e;
        }

        return self::payload($response)->keys();
    }

    /**
     * Every version of the index, oldest first.
     *
     * @return list<string>
     */
    public function versions(IndexDefinition $definition): array
    {
        $response = $this->client->cat()->indices([
            'index' => $definition->alias().'_*',
            'format' => 'json',
            'h' => 'index',
        ]);

        $names = array_map(static fn (Payload $row): string => $row->string('index'), self::payload($response)->items());
        sort($names);

        return $names;
    }

    private static function payload(mixed $response): Payload
    {
        if (! $response instanceof Elasticsearch) {
            throw new LogicException('The Elasticsearch client is configured for async responses.');
        }

        return Payload::of($response->asArray());
    }
}

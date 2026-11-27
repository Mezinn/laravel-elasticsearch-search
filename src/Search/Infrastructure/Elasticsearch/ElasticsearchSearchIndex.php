<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Elasticsearch;

use App\Search\Domain\Index\RebuildAlreadyRunning;
use App\Search\Domain\Index\RebuildReport;
use App\Search\Domain\Index\SearchIndex;
use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Search\Infrastructure\Catalog\ProductSnapshot;
use App\Shared\Infrastructure\Elasticsearch\Index\BulkResponse;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildInProgress;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildRegistry;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexManager;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Response\Elasticsearch;
use LogicException;
use RuntimeException;

/**
 * Writes products to Elasticsearch.
 *
 * Every write carries an external version, products.updated_at in microseconds, with
 * version_type=external_gte. That makes writes order-independent: if a rebuild reads a
 * product, a sync job then indexes a newer copy, and only afterwards the rebuild flushes its
 * batch, Elasticsearch rejects the stale copy with a 409 instead of overwriting the newer one.
 */
final readonly class ElasticsearchSearchIndex implements SearchIndex
{
    /**
     * @param positive-int $batchSize
     * @param non-negative-int $keepPrevious
     */
    public function __construct(
        private Client $client,
        private IndexManager $indices,
        private IndexBuildRegistry $builds,
        private ProductIndex $definition,
        private CatalogReader $catalog,
        private int $batchSize,
        private int $keepPrevious,
    ) {}

    public function rebuild(callable $progress): RebuildReport
    {
        $started = microtime(true);
        $version = $this->indices->create($this->definition);

        try {
            // From here on, sync jobs write to the live alias *and* the new version.
            $this->builds->start($this->definition, $version);
        } catch (IndexBuildInProgress $e) {
            $this->indices->delete($version);

            throw new RebuildAlreadyRunning($e->getMessage(), previous: $e);
        }

        try {
            $result = BulkResponse::empty();

            foreach ($this->catalog->chunks($this->batchSize) as $snapshots) {
                $result = $result->merge($this->write($snapshots, [$version]));
                $progress(count($snapshots));
            }

            $this->indices->finishBulkLoad($this->definition, $version);
            $previous = $this->indices->swapAlias($this->definition, $version);
        } finally {
            $this->builds->finish($this->definition);
        }

        return new RebuildReport(
            version: $version,
            previous: $previous,
            deleted: $this->indices->prune($this->definition, $this->keepPrevious),
            documents: $result->written,
            stale: $result->stale,
            seconds: microtime(true) - $started,
        );
    }

    public function rollback(): ?string
    {
        return $this->indices->rollback($this->definition);
    }

    public function releaseRebuildLock(): void
    {
        $this->builds->finish($this->definition);
    }

    /**
     * @param list<ProductSnapshot> $snapshots
     * @param list<string> $targets index names or aliases to write to
     */
    private function write(array $snapshots, array $targets): BulkResponse
    {
        $body = [];

        foreach ($targets as $target) {
            foreach ($snapshots as $snapshot) {
                $body[] = ['index' => ['_index' => $target, '_id' => (string) $snapshot->id, 'version' => $snapshot->version, 'version_type' => 'external_gte']];
                $body[] = ProductDocument::from($snapshot);
            }
        }

        if ($body === []) {
            return BulkResponse::empty();
        }

        $response = $this->client->bulk(['body' => $body]);

        if (! $response instanceof Elasticsearch) {
            throw new LogicException('Expected a synchronous Elasticsearch response.');
        }

        $result = BulkResponse::fromArray($response->asArray());

        if ($result->failed()) {
            throw new RuntimeException('Bulk indexing failed: '.implode('; ', array_slice($result->failures, 0, 5)));
        }

        return $result;
    }
}

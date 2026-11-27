<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Elasticsearch;

use App\Search\Domain\Index\RebuildAlreadyRunning;
use App\Search\Domain\Index\RebuildReport;
use App\Search\Domain\Index\SearchIndex;
use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Shared\Infrastructure\Elasticsearch\Index\BulkResponse;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildInProgress;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexBuildRegistry;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexManager;

/**
 * Rebuilds the products index from the catalogue, one version at a time.
 */
final readonly class ElasticsearchSearchIndex implements SearchIndex
{
    /**
     * @param positive-int $batchSize
     * @param non-negative-int $keepPrevious
     */
    public function __construct(
        private ProductDocumentWriter $writer,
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
                $result = $result->merge($this->writer->write($snapshots, [$version]));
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
}

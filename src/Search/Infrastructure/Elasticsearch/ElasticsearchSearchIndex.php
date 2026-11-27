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

/**
 * The products index: rebuilt from the catalogue one version at a time, and kept in sync
 * with it in between.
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

    public function sync(array $productIds): void
    {
        $snapshots = $this->catalog->snapshots($productIds);
        $found = array_map(static fn (ProductSnapshot $snapshot): int => $snapshot->id, $snapshots);

        $this->writer->write($snapshots, $this->liveTargets(), array_values(array_diff($productIds, $found)));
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
     * The live alias, plus the version being built if a rebuild is running.
     *
     * @return list<string>
     */
    private function liveTargets(): array
    {
        $targets = [];

        // Writing to an alias that doesn't exist yet would make Elasticsearch auto-create a plain
        // index under that name and block the alias. Before the first rebuild, there's nothing to sync.
        if ($this->indices->exists($this->definition)) {
            $targets[] = $this->definition->alias();
        }

        $building = $this->builds->building($this->definition);

        if ($building !== null) {
            $targets[] = $building;
        }

        return $targets;
    }
}

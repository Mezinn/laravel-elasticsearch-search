<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Console;

use App\Search\Application\RebuildIndex\RebuildIndex;
use App\Search\Application\RebuildIndex\RebuildIndexHandler;
use App\Search\Application\ReleaseRebuildLock\ReleaseRebuildLock;
use App\Search\Application\ReleaseRebuildLock\ReleaseRebuildLockHandler;
use App\Search\Application\RollbackIndex\RollbackIndex;
use App\Search\Application\RollbackIndex\RollbackIndexHandler;
use App\Search\Domain\Index\RebuildAlreadyRunning;
use App\Search\Domain\Index\RebuildReport;
use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Search\Infrastructure\Elasticsearch\ProductIndex;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexManager;
use Illuminate\Console\Command;

final class ReindexCommand extends Command
{
    protected $signature = 'search:reindex
        {--rollback : Switch back to the previous index version instead of rebuilding}
        {--unlock : Clear the lock left behind by a crashed rebuild}
        {--if-missing : Only build if no version is being served yet}';

    protected $description = 'Rebuild the products index into a new version and switch to it without downtime';

    public function handle(
        RebuildIndexHandler $rebuild,
        RollbackIndexHandler $rollback,
        ReleaseRebuildLockHandler $release,
        CatalogReader $catalog,
        IndexManager $indices,
        ProductIndex $definition,
    ): int {
        if ($this->option('if-missing') === true && $indices->exists($definition)) {
            $this->components->info('The index is already being served; nothing to do.');

            return self::SUCCESS;
        }

        if ($this->option('unlock') === true) {
            $release(new ReleaseRebuildLock);
            $this->components->info('Rebuild lock released.');

            return self::SUCCESS;
        }

        if ($this->option('rollback') === true) {
            $version = $rollback(new RollbackIndex);

            if ($version === null) {
                $this->components->error('There is no previous version to roll back to.');

                return self::FAILURE;
            }

            $this->components->info("Now serving {$version}.");

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($catalog->count());

        try {
            $report = $rebuild(new RebuildIndex(static fn (int $written) => $bar->advance($written)));
        } catch (RebuildAlreadyRunning $e) {
            $this->components->error($e->getMessage().' If it crashed, run `search:reindex --unlock`.');

            return self::FAILURE;
        }

        $bar->finish();
        $this->newLine(2);
        $this->report($report);

        return self::SUCCESS;
    }

    private function report(RebuildReport $report): void
    {
        $this->components->twoColumnDetail('Now serving', $report->version);
        $this->components->twoColumnDetail('Previously', $report->previous === [] ? '(none)' : implode(', ', $report->previous));
        $this->components->twoColumnDetail('Documents', number_format($report->documents));
        $this->components->twoColumnDetail('Skipped as stale', (string) $report->stale);
        $this->components->twoColumnDetail('Deleted old versions', $report->deleted === [] ? '(none)' : implode(', ', $report->deleted));
        $this->components->twoColumnDetail('Took', sprintf('%.1fs (%s docs/s)', $report->seconds, number_format($report->documents / max($report->seconds, 0.001))));
    }
}

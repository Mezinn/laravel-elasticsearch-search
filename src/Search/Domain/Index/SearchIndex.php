<?php

declare(strict_types=1);

namespace App\Search\Domain\Index;

interface SearchIndex
{
    /**
     * Builds a new version from the whole catalogue and switches to it without downtime.
     *
     * @param callable(int): void $progress receives the number of products written per batch
     *
     * @throws RebuildAlreadyRunning
     */
    public function rebuild(callable $progress): RebuildReport;

    /**
     * Brings the given products in line with the catalogue: indexes the ones that exist and
     * deletes the ones that don't, in the live version and in one being built.
     *
     * @param list<int> $productIds
     */
    public function sync(array $productIds): void;

    /**
     * Switches back to the previous version; returns it, or null if there is none.
     */
    public function rollback(): ?string;

    /**
     * Clears the "rebuild running" lock left behind by a crashed rebuild.
     */
    public function releaseRebuildLock(): void;
}

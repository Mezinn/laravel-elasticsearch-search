<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Index;

use Illuminate\Contracts\Cache\Repository;

/**
 * Remembers which index is being built for an alias, in the shared cache so queue workers
 * see it too. While a build runs, live updates have to reach the new index as well, or
 * they are lost when the alias swaps.
 */
final readonly class IndexBuildRegistry
{
    /** How long a marker survives if the build process dies without clearing it. */
    private const int TTL_SECONDS = 6 * 3600;

    public function __construct(private Repository $cache) {}

    /**
     * @throws IndexBuildInProgress
     */
    public function start(IndexDefinition $definition, string $index): void
    {
        if (! $this->cache->add($this->key($definition), $index, self::TTL_SECONDS)) {
            throw IndexBuildInProgress::for($definition->alias(), $this->building($definition) ?? 'unknown');
        }
    }

    public function building(IndexDefinition $definition): ?string
    {
        $index = $this->cache->get($this->key($definition));

        return is_string($index) ? $index : null;
    }

    public function finish(IndexDefinition $definition): void
    {
        $this->cache->forget($this->key($definition));
    }

    private function key(IndexDefinition $definition): string
    {
        return 'elasticsearch:building:'.$definition->alias();
    }
}

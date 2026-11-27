<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Index;

use RuntimeException;

final class IndexBuildInProgress extends RuntimeException
{
    public static function for(string $alias, string $index): self
    {
        return new self(sprintf('A rebuild of "%s" into "%s" is already running.', $alias, $index));
    }
}

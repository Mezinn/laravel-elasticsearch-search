<?php

declare(strict_types=1);

namespace App\Search\Application\RollbackIndex;

use App\Search\Domain\Index\SearchIndex;

final readonly class RollbackIndexHandler
{
    public function __construct(private SearchIndex $index) {}

    /**
     * @return string|null the version now being served, or null if there was nothing to go back to
     */
    public function __invoke(RollbackIndex $command): ?string
    {
        return $this->index->rollback();
    }
}

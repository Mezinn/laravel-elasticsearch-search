<?php

declare(strict_types=1);

namespace App\Search\Application\RebuildIndex;

use App\Search\Domain\Index\RebuildReport;
use App\Search\Domain\Index\SearchIndex;

final readonly class RebuildIndexHandler
{
    public function __construct(private SearchIndex $index) {}

    public function __invoke(RebuildIndex $command): RebuildReport
    {
        return $this->index->rebuild($command->progress ?? static function (int $written): void {});
    }
}

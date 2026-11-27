<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Elasticsearch;

use App\Catalog\Domain\Event\BrandRenamed;

/**
 * Facet labels are cached; a renamed brand needs its new label right away.
 */
final readonly class FlushFacetLabels
{
    public function __construct(private FacetLabels $labels) {}

    public function __invoke(BrandRenamed $event): void
    {
        $this->labels->flush();
    }
}

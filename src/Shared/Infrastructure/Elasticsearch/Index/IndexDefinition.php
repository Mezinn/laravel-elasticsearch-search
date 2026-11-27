<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Elasticsearch\Index;

interface IndexDefinition
{
    /**
     * The alias readers and writers use. Concrete indices are named "{alias}_{timestamp}".
     */
    public function alias(): string;

    /**
     * @return array<string, mixed>
     */
    public function settings(): array;

    /**
     * @return array<string, mixed>
     */
    public function mappings(): array;

    /**
     * Replicas to restore once a bulk load is done.
     */
    public function replicas(): int;
}

<?php

declare(strict_types=1);

namespace App\Shared\Domain;

interface AggregateRoot
{
    /**
     * Returns the events recorded since the last call and forgets them.
     *
     * @return list<DomainEvent>
     */
    public function pullEvents(): array;
}

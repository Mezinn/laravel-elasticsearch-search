<?php

declare(strict_types=1);

use App\Shared\Domain\AggregateRoot;
use App\Shared\Domain\DomainEvent;
use App\Shared\Domain\RecordsEvents;

it('hands out recorded events once', function (): void {
    $event = new class implements DomainEvent {};
    $aggregate = new class($event) implements AggregateRoot
    {
        use RecordsEvents;

        public function __construct(DomainEvent $event)
        {
            $this->record($event);
        }
    };

    expect($aggregate->pullEvents())->toBe([$event])
        ->and($aggregate->pullEvents())->toBe([]);
});

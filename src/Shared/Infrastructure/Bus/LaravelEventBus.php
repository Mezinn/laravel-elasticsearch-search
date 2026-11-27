<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use App\Shared\Application\EventBus;
use App\Shared\Domain\DomainEvent;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\DatabaseTransactionsManager;

final readonly class LaravelEventBus implements EventBus
{
    public function __construct(
        private Dispatcher $dispatcher,
        private DatabaseTransactionsManager $transactions,
    ) {}

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->transactions->addCallback(fn () => $this->dispatcher->dispatch($event));
        }
    }
}

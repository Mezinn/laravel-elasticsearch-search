<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Queue;

use App\Search\Application\SyncProducts\SyncProducts;
use App\Search\Application\SyncProducts\SyncProductsHandler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SyncProductsJob implements ShouldQueue
{
    use Queueable;

    public const string QUEUE = 'search';

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [2, 10, 30, 120];

    /**
     * @param non-empty-list<int> $productIds
     */
    public function __construct(public readonly array $productIds)
    {
        $this->onQueue(self::QUEUE);
    }

    public function handle(SyncProductsHandler $handler): void
    {
        $handler(new SyncProducts($this->productIds));
    }
}

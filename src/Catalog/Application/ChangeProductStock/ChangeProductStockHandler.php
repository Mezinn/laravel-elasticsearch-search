<?php

declare(strict_types=1);

namespace App\Catalog\Application\ChangeProductStock;

use App\Catalog\Domain\Product\ProductId;
use App\Catalog\Domain\Product\ProductRepository;
use App\Catalog\Domain\Product\Stock;
use App\Shared\Application\EventBus;

final readonly class ChangeProductStockHandler
{
    public function __construct(
        private ProductRepository $products,
        private EventBus $events,
    ) {}

    public function __invoke(ChangeProductStock $command): void
    {
        $product = $this->products->get(ProductId::fromInt($command->productId));

        $product->changeStock(Stock::of($command->units));

        $this->products->save($product);
        $this->events->publish(...$product->pullEvents());
    }
}

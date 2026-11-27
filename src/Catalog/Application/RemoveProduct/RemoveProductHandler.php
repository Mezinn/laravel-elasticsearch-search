<?php

declare(strict_types=1);

namespace App\Catalog\Application\RemoveProduct;

use App\Catalog\Domain\Product\ProductId;
use App\Catalog\Domain\Product\ProductRepository;
use App\Shared\Application\EventBus;

final readonly class RemoveProductHandler
{
    public function __construct(
        private ProductRepository $products,
        private EventBus $events,
    ) {}

    public function __invoke(RemoveProduct $command): void
    {
        $product = $this->products->get(ProductId::fromInt($command->productId));

        $product->remove();

        $this->products->remove($product);
        $this->events->publish(...$product->pullEvents());
    }
}

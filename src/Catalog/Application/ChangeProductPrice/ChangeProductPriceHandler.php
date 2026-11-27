<?php

declare(strict_types=1);

namespace App\Catalog\Application\ChangeProductPrice;

use App\Catalog\Domain\Product\ProductId;
use App\Catalog\Domain\Product\ProductRepository;
use App\Shared\Application\EventBus;
use App\Shared\Domain\Money;

final readonly class ChangeProductPriceHandler
{
    public function __construct(
        private ProductRepository $products,
        private EventBus $events,
    ) {}

    public function __invoke(ChangeProductPrice $command): void
    {
        $product = $this->products->get(ProductId::fromInt($command->productId));

        $product->changePrice(Money::fromCents($command->priceCents));

        $this->products->save($product);
        $this->events->publish(...$product->pullEvents());
    }
}

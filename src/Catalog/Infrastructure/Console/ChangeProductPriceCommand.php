<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Console;

use App\Catalog\Application\ChangeProductPrice\ChangeProductPrice;
use App\Catalog\Application\ChangeProductPrice\ChangeProductPriceHandler;
use App\Shared\Domain\Money;
use Illuminate\Console\Command;

final class ChangeProductPriceCommand extends Command
{
    use HandlesDomainErrors;

    protected $signature = 'catalog:product:price {id : Product id} {price : New price in euros, e.g. 79.99}';

    protected $description = 'Change the price of a product';

    public function handle(ChangeProductPriceHandler $handler): int
    {
        return $this->attempt(function () use ($handler): string {
            $price = Money::fromEuros($this->numberArgument('price'));
            $handler(new ChangeProductPrice($this->integerArgument('id'), $price->cents()));

            return sprintf('Product %d now costs €%.2f.', $this->integerArgument('id'), $price->euros());
        });
    }
}

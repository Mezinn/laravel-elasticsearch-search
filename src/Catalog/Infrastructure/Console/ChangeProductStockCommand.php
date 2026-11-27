<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Console;

use App\Catalog\Application\ChangeProductStock\ChangeProductStock;
use App\Catalog\Application\ChangeProductStock\ChangeProductStockHandler;
use Illuminate\Console\Command;

final class ChangeProductStockCommand extends Command
{
    use HandlesDomainErrors;

    protected $signature = 'catalog:product:stock {id : Product id} {units : Units in stock}';

    protected $description = 'Change the stock of a product';

    public function handle(ChangeProductStockHandler $handler): int
    {
        return $this->attempt(function () use ($handler): string {
            $handler(new ChangeProductStock($this->integerArgument('id'), $this->integerArgument('units')));

            return sprintf('Product %d now has %d in stock.', $this->integerArgument('id'), $this->integerArgument('units'));
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Console;

use App\Catalog\Application\RemoveProduct\RemoveProduct;
use App\Catalog\Application\RemoveProduct\RemoveProductHandler;
use Illuminate\Console\Command;

final class RemoveProductCommand extends Command
{
    use HandlesDomainErrors;

    protected $signature = 'catalog:product:remove {id : Product id}';

    protected $description = 'Remove a product from the catalogue';

    public function handle(RemoveProductHandler $handler): int
    {
        return $this->attempt(function () use ($handler): string {
            $handler(new RemoveProduct($this->integerArgument('id')));

            return sprintf('Product %d removed.', $this->integerArgument('id'));
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Console;

use App\Catalog\Application\RenameBrand\RenameBrand;
use App\Catalog\Application\RenameBrand\RenameBrandHandler;
use Illuminate\Console\Command;

final class RenameBrandCommand extends Command
{
    use HandlesDomainErrors;

    protected $signature = 'catalog:brand:rename {slug : Brand slug} {name : New display name}';

    protected $description = 'Rename a brand (its slug stays the same)';

    public function handle(RenameBrandHandler $handler): int
    {
        return $this->attempt(function () use ($handler): string {
            $handler(new RenameBrand($this->stringArgument('slug'), $this->stringArgument('name')));

            return sprintf('Brand "%s" is now called "%s".', $this->stringArgument('slug'), $this->stringArgument('name'));
        });
    }
}

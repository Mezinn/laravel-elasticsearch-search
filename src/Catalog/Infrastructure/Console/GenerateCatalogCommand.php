<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Console;

use App\Catalog\Infrastructure\Generator\CatalogGenerator;
use App\Catalog\Infrastructure\Persistence\ProductRecord;
use Illuminate\Console\Command;

final class GenerateCatalogCommand extends Command
{
    protected $signature = 'catalog:generate
        {--count=100000 : Number of products to generate}
        {--seed=42 : Random seed; the same seed gives the same catalogue}
        {--fresh : Delete existing products first}
        {--if-empty : Do nothing if there already are products}';

    protected $description = 'Fill the database with a synthetic multilingual product catalogue';

    public function handle(CatalogGenerator $generator): int
    {
        $count = (int) filter_var($this->option('count'), FILTER_VALIDATE_INT);
        $seed = (int) filter_var($this->option('seed'), FILTER_VALIDATE_INT);

        if ($count < 1) {
            $this->components->error('--count must be a positive whole number.');

            return self::FAILURE;
        }

        if ($this->option('if-empty') === true && ProductRecord::query()->toBase()->exists()) {
            $this->components->info('The catalogue already has products; nothing to do.');

            return self::SUCCESS;
        }

        if ($this->option('fresh') === true) {
            ProductRecord::query()->delete();
        }

        $started = microtime(true);
        $generator->seedTaxonomy();

        $bar = $this->output->createProgressBar($count);
        $generator->generate($count, $seed, static fn (int $written) => $bar->advance($written));
        $bar->finish();
        $this->newLine(2);

        $this->components->info(sprintf(
            'Generated %s products in %.1fs. Run `php artisan search:reindex` to make them searchable.',
            number_format($count),
            microtime(true) - $started,
        ));

        return self::SUCCESS;
    }
}

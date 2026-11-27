<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Console;

use App\Search\Application\SearchProducts\SearchProducts;
use App\Search\Application\SearchProducts\SearchProductsHandler;
use App\Search\Application\SuggestProducts\SuggestProducts;
use App\Search\Application\SuggestProducts\SuggestProductsHandler;
use App\Search\Domain\Criteria\FacetSelection;
use App\Search\Domain\Criteria\Page;
use App\Search\Domain\Criteria\PriceRange;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\Criteria\Sort;
use App\Search\Infrastructure\Catalog\CatalogReader;
use App\Search\Infrastructure\Laravel\SearchConfig;
use App\Shared\Domain\Locale;
use App\Shared\Domain\Money;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Factory as Http;
use RuntimeException;

/**
 * Sequential latency benchmark (concurrency 1) for a handful of realistic query shapes.
 *
 * Three numbers per query: "ES" is the time Elasticsearch reports, "Service" is the use case
 * called in-process (request building, HTTP to Elasticsearch, decoding, mapping), and "HTTP"
 * is GET /api/... through nginx and php-fpm when --http is given. Every iteration uses a
 * different query, so this doesn't measure one cached request over and over.
 *
 * @phpstan-type Scenario array{search?: Closure(): SearchCriteria, suggest?: Closure(): string, http: Closure(): array{string, array<string, mixed>}}
 */
final class BenchmarkCommand extends Command
{
    protected $signature = 'search:benchmark
        {--iterations=300 : Measured queries per scenario}
        {--warmup=30 : Unmeasured queries per scenario first}
        {--http= : Base URL of the app, e.g. http://nginx, to also measure end-to-end latency}
        {--seed=7 : Seed for generating queries}
        {--output= : Also write the results as Markdown to this file}';

    protected $description = 'Measure p50/p95/p99 search latency for several query shapes';

    public function handle(SearchProductsHandler $search, SuggestProductsHandler $suggest, CatalogReader $catalog, SearchConfig $config, Http $http): int
    {
        $queries = BenchmarkQueries::fromCatalog($catalog, $config->stringList('search.german_compound_words'), (int) $this->option('seed'));

        $iterations = max(1, (int) $this->option('iterations'));
        $warmup = max(0, (int) $this->option('warmup'));
        $baseUrl = is_string($this->option('http')) ? rtrim($this->option('http'), '/') : null;

        $rows = [];
        foreach ($this->scenarios($queries) as $name => $scenario) {
            $samples = ['es' => [], 'service' => [], 'http' => []];

            for ($i = 0; $i < $warmup + $iterations; $i++) {
                $measured = $this->runOnce($scenario, $search, $suggest, $http, $baseUrl);

                if ($i >= $warmup) {
                    foreach ($measured as $key => $value) {
                        $samples[$key][] = $value;
                    }
                }
            }

            $rows[] = [
                $name,
                self::percentile($samples['es'], 50), self::percentile($samples['es'], 95),
                self::percentile($samples['service'], 50), self::percentile($samples['service'], 95), self::percentile($samples['service'], 99),
                ...($baseUrl === null ? [] : [self::percentile($samples['http'], 50), self::percentile($samples['http'], 95), self::percentile($samples['http'], 99)]),
            ];
        }

        $headers = ['Scenario', 'ES p50', 'ES p95', 'Service p50', 'Service p95', 'Service p99', ...($baseUrl === null ? [] : ['HTTP p50', 'HTTP p95', 'HTTP p99'])];
        $this->components->info(sprintf('%s products, %d queries per scenario after %d warm-up, concurrency 1, times in ms.', number_format($catalog->count()), $iterations, $warmup));
        $this->table($headers, $rows);

        $output = $this->option('output');
        if (is_string($output) && $output !== '') {
            file_put_contents($output, self::markdown($headers, $rows));
            $this->components->info("Written to {$output}.");
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, Scenario>
     */
    private function scenarios(BenchmarkQueries $queries): array
    {
        $search = static fn (Closure $criteria): array => [
            'search' => $criteria,
            'http' => static fn (): array => ['/api/search', []],
        ];

        return [
            'Single word ("headphones")' => $search(static fn (): SearchCriteria => SearchCriteria::create(text: $queries->word())),
            'Several words ("wireless headphones black")' => $search(static fn (): SearchCriteria => SearchCriteria::create(text: $queries->phrase())),
            'Typo ("hedphones")' => $search(static fn (): SearchCriteria => SearchCriteria::create(text: $queries->typo())),
            'Text, brand, price and stock filters' => $search(static fn (): SearchCriteria => SearchCriteria::create(
                text: $queries->word(),
                selection: FacetSelection::of(brands: [$queries->brand()]),
                price: PriceRange::between(Money::fromCents(2000), Money::fromCents($queries->number(100, 1500) * 100)),
                inStockOnly: true,
            )),
            'Category browse by price, pages 1–40' => $search(static fn (): SearchCriteria => SearchCriteria::create(
                selection: FacetSelection::of(categories: [$queries->category()]),
                sort: Sort::PriceAscending,
                page: Page::of($queries->number(1, 40)),
            )),
            'German compound part ("schuhe")' => $search(static fn (): SearchCriteria => SearchCriteria::create(text: $queries->compoundPart(), locale: Locale::German)),
            'Autocomplete, 3–6 characters' => [
                'suggest' => static fn (): string => $queries->prefix(),
                'http' => static fn (): array => ['/api/autocomplete', []],
            ],
        ];
    }

    /**
     * @param Scenario $scenario
     * @return array{es: float, service: float, http?: float}
     */
    private function runOnce(array $scenario, SearchProductsHandler $search, SuggestProductsHandler $suggest, Http $http, ?string $baseUrl): array
    {
        $started = hrtime(true);

        if (isset($scenario['suggest'])) {
            $prefix = ($scenario['suggest'])();
            $took = $suggest(new SuggestProducts($prefix, Locale::English))->tookMs;
            $query = ['q' => $prefix];
        } elseif (isset($scenario['search'])) {
            $criteria = ($scenario['search'])();
            $took = $search(new SearchProducts($criteria))->tookMs;
            $query = self::queryString($criteria);
        } else {
            throw new RuntimeException('A scenario needs a search or a suggest step.');
        }

        $measured = ['es' => (float) $took, 'service' => (hrtime(true) - $started) / 1e6];

        if ($baseUrl !== null) {
            [$path] = ($scenario['http'])();
            $started = hrtime(true);
            $http->createPendingRequest()->acceptJson()->get($baseUrl.$path, $query)->throw();
            $measured['http'] = (hrtime(true) - $started) / 1e6;
        }

        return $measured;
    }

    /**
     * @return array<string, mixed>
     */
    private static function queryString(SearchCriteria $criteria): array
    {
        return array_filter([
            'q' => $criteria->text(),
            'locale' => $criteria->locale()->value,
            'brand' => $criteria->selection()->brands() === [] ? null : $criteria->selection()->brands(),
            'category' => $criteria->selection()->categories() === [] ? null : $criteria->selection()->categories(),
            'price_min' => $criteria->price()?->min()?->euros(),
            'price_max' => $criteria->price()?->max()?->euros(),
            'in_stock' => $criteria->inStockOnly() ? 1 : null,
            'sort' => $criteria->sort()->value,
            'page' => $criteria->page()->number(),
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param list<float> $samples
     */
    private static function percentile(array $samples, int $percentile): string
    {
        if ($samples === []) {
            return '–';
        }

        sort($samples);
        $value = $samples[max(0, (int) ceil($percentile / 100 * count($samples)) - 1)] ?? 0.0;

        return $value < 10 ? number_format($value, 1) : number_format($value, 0);
    }

    /**
     * @param list<string> $headers
     * @param list<list<string>> $rows
     */
    private static function markdown(array $headers, array $rows): string
    {
        $lines = ['| '.implode(' | ', $headers).' |', '|'.str_repeat(' --- |', count($headers))];

        foreach ($rows as $row) {
            $lines[] = '| '.implode(' | ', $row).' |';
        }

        return implode("\n", $lines)."\n";
    }
}

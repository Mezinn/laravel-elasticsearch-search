<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Elasticsearch;

use App\Search\Domain\Criteria\MatchMode;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\Criteria\Sort;
use App\Search\Domain\ProductSearchEngine;
use App\Search\Domain\Result\Facet;
use App\Search\Domain\Result\FacetName;
use App\Search\Domain\Result\FacetValue;
use App\Search\Domain\Result\ProductHit;
use App\Search\Domain\Result\Reference;
use App\Search\Domain\Result\SearchResult;
use App\Search\Domain\Result\SuggestedProduct;
use App\Search\Domain\Result\Suggestions;
use App\Shared\Domain\Locale;
use App\Shared\Domain\Money;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation\FilterAggregation;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Aggregation\TermsAggregation;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Node;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\BoolQuery;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\FunctionScore;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Fuzziness;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MatchAll;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MatchPhrase;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MultiMatch;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\MultiMatchType;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Operator;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Query\Term;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\BoostMode;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\FieldModifier;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\ScoreFunction;
use App\Shared\Infrastructure\Elasticsearch\Dsl\Score\ScoreMode;
use App\Shared\Infrastructure\Elasticsearch\Search\Bucket;
use App\Shared\Infrastructure\Elasticsearch\Search\Hit;
use App\Shared\Infrastructure\Elasticsearch\Search\Payload;
use App\Shared\Infrastructure\Elasticsearch\Search\RangeFacet;
use App\Shared\Infrastructure\Elasticsearch\Search\SearchRequestBuilder;
use App\Shared\Infrastructure\Elasticsearch\Search\SearchResponse;
use App\Shared\Infrastructure\Elasticsearch\Search\SortOrder;
use App\Shared\Infrastructure\Elasticsearch\Search\TermsFacet;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Response\Elasticsearch;
use LogicException;

final readonly class ElasticsearchProductSearchEngine implements ProductSearchEngine
{
    /** @var list<int> */
    public const array PRICE_EDGES = [25, 50, 100, 250, 500, 1000];

    public function __construct(
        private Client $client,
        private ProductIndex $index,
        private FacetLabels $labels,
    ) {}

    public function search(SearchCriteria $criteria, MatchMode $mode): SearchResult
    {
        $request = $this->request($criteria, $mode);
        $response = SearchResponse::fromArray($this->execute($request->build()), $request->facets());

        return new SearchResult(
            products: array_map(fn (Hit $hit): ProductHit => $this->hit($hit, $criteria->locale()), $response->hits),
            facets: $this->facets($response, $criteria->locale()),
            total: $response->total,
            totalIsExact: $response->totalIsExact,
            tookMs: $response->tookMs,
        );
    }

    /**
     * The request body for the given criteria; public so it can be shown for debugging.
     */
    public function request(SearchCriteria $criteria, MatchMode $mode): SearchRequestBuilder
    {
        $locale = $criteria->locale()->value;
        $selection = $criteria->selection();
        $text = $criteria->text();

        $request = (new SearchRequestBuilder)
            ->query($text === null ? new MatchAll : $this->textQuery($text, $criteria->locale(), $mode))
            ->facet(new TermsFacet(FacetName::Department->value, 'category.department', selected: $selection->departments()))
            ->facet(new TermsFacet(FacetName::Category->value, 'category.slug', size: 40, selected: $selection->categories()))
            ->facet(new TermsFacet(FacetName::Brand->value, 'brand.slug', size: 25, selected: $selection->brands()))
            ->facet(new RangeFacet(FacetName::Price->value, 'price', self::PRICE_EDGES, $criteria->price()?->min()?->euros(), $criteria->price()?->max()?->euros()))
            ->facet(new TermsFacet(FacetName::Color->value, 'color', selected: $selection->colors()))
            ->facet(new TermsFacet(FacetName::Material->value, 'material', selected: $selection->materials()))
            ->page($criteria->page()->number(), $criteria->page()->size())
            ->source(['id', 'sku', "name.{$locale}", 'brand', 'category.slug', "category.name.{$locale}", 'color', 'material', 'price', 'stock', 'rating', 'review_count']);

        if ($criteria->inStockOnly()) {
            $request->filter(new Term('in_stock', true));
        }

        if ($text !== null) {
            $request->highlight("name.{$locale}");
        }

        return match ($criteria->sort()) {
            Sort::PriceAscending => $request->sortBy('price', SortOrder::Ascending),
            Sort::PriceDescending => $request->sortBy('price', SortOrder::Descending),
            Sort::Newest => $request->sortBy('created_at', SortOrder::Descending),
            Sort::TopRated => $request->sortBy('rating', SortOrder::Descending)->sortBy('review_count', SortOrder::Descending),
            // Among equally good matches, prefer what can ship today and what other people bought.
            // Without a text query this is the browse order.
            Sort::Relevance => $request
                ->boostWhere(new Term('in_stock', true), 0.5)
                ->boostByField('sales_count', 0.25, FieldModifier::Log1p),
        };
    }

    public function suggest(string $prefix, Locale $locale, int $limit): Suggestions
    {
        $name = "name.{$locale->value}";

        $query = new FunctionScore(
            query: new BoolQuery(
                should: [
                    new MultiMatch($prefix, ["{$name}.autocomplete", 'brand.name.autocomplete^2'], operator: Operator::And),
                    // Whole-word matches beat prefix-only matches.
                    new MultiMatch($prefix, [$name, 'brand.name'], operator: Operator::And, boost: 2.0),
                ],
                minimumShouldMatch: 1,
            ),
            functions: [ScoreFunction::weight(1.0), ScoreFunction::fieldValueFactor('sales_count', 0.5, FieldModifier::Log1p)],
            scoreMode: ScoreMode::Sum,
            boostMode: BoostMode::Multiply,
        );

        $response = Payload::of($this->execute([
            'size' => $limit,
            '_source' => ['id', $name, 'brand.name', 'price'],
            'query' => $query->toArray(),
            'aggs' => [
                'categories' => (new TermsAggregation('category.slug', 3))->toArray(),
                'brands' => (new FilterAggregation(
                    new MultiMatch($prefix, ['brand.name.autocomplete'], operator: Operator::And),
                    ['brands' => new TermsAggregation('brand.slug', 3)],
                ))->toArray(),
            ],
        ]));
        $aggregations = $response->object('aggregations');

        return new Suggestions(
            products: array_map(static function (Payload $hit) use ($locale): SuggestedProduct {
                $source = $hit->object('_source');

                return new SuggestedProduct(
                    id: (int) $hit->string('_id'),
                    name: $source->object('name')->string($locale->value),
                    brand: $source->object('brand')->string('name'),
                    price: Money::fromEuros($source->float('price')),
                );
            }, $response->object('hits')->objects('hits')),
            brands: $this->suggestedValues(FacetName::Brand, $aggregations->object('brands')->object('brands'), $locale),
            categories: $this->suggestedValues(FacetName::Category, $aggregations->object('categories'), $locale),
            tookMs: $response->int('took'),
        );
    }

    private function textQuery(string $text, Locale $locale, MatchMode $mode): Node
    {
        $name = "name.{$locale->value}";
        $folded = $locale === Locale::Polish ? ['name.pl.folded'] : [];

        $clauses = [
            // Every word present somewhere across name, brand and category, scored as one field.
            new MultiMatch(
                text: $text,
                fields: ["{$name}^3", 'brand.name^2', "category.name.{$locale->value}^1.5", "description.{$locale->value}^0.3", ...array_map(static fn (string $f): string => "{$f}^2", $folded)],
                type: MultiMatchType::CrossFields,
                operator: Operator::And,
                boost: 2.0,
                name: 'exact',
            ),
            new MatchPhrase($name, $text, slop: 1, boost: 2.0),
            // Someone pasting a SKU wants exactly that product.
            new Term('sku', $text, boost: 20.0),
        ];

        if ($mode === MatchMode::Fuzzy) {
            // Short fields only; it scores below the exact clause, so whatever matches exactly still leads.
            $clauses[] = new MultiMatch(
                text: $text,
                fields: [$name, 'brand.name', ...$folded],
                type: MultiMatchType::BestFields,
                operator: Operator::And,
                fuzziness: Fuzziness::auto(),
                name: 'fuzzy',
            );
        }

        return new BoolQuery(should: $clauses, minimumShouldMatch: 1);
    }

    private function hit(Hit $hit, Locale $locale): ProductHit
    {
        $source = $hit->source;
        $category = $source->object('category');

        return new ProductHit(
            id: $source->int('id'),
            sku: $source->string('sku'),
            name: $source->object('name')->string($locale->value),
            highlightedName: $hit->highlighted("name.{$locale->value}"),
            brand: new Reference($source->object('brand')->string('slug'), $source->object('brand')->string('name')),
            category: new Reference($category->string('slug'), $category->object('name')->string($locale->value)),
            color: $source->string('color'),
            material: $source->string('material'),
            price: Money::fromEuros($source->float('price')),
            stock: $source->int('stock'),
            rating: $source->nullableFloat('rating'),
            reviewCount: $source->int('review_count'),
            score: $hit->score,
        );
    }

    /**
     * @return list<Facet>
     */
    private function facets(SearchResponse $response, Locale $locale): array
    {
        $facets = [];

        foreach ($response->facets as $name => $buckets) {
            $facet = FacetName::from($name);

            $facets[] = new Facet($facet, array_map(fn (Bucket $bucket): FacetValue => $facet === FacetName::Price
                ? $this->priceValue($bucket)
                : new FacetValue($bucket->value, $this->labels->label($facet, $bucket->value, $locale), $bucket->count, $bucket->selected), $buckets));
        }

        return $facets;
    }

    private function priceValue(Bucket $bucket): FacetValue
    {
        $from = $bucket->from === null ? null : Money::fromEuros($bucket->from);
        $to = $bucket->to === null ? null : Money::fromEuros($bucket->to);

        return new FacetValue($bucket->value, $this->labels->priceLabel($from, $to), $bucket->count, $bucket->selected, $from, $to);
    }

    /**
     * @return list<FacetValue>
     */
    private function suggestedValues(FacetName $facet, Payload $aggregation, Locale $locale): array
    {
        return array_map(fn (Payload $bucket): FacetValue => new FacetValue(
            $bucket->string('key'),
            $this->labels->label($facet, $bucket->string('key'), $locale),
            $bucket->int('doc_count'),
            false,
        ), $aggregation->objects('buckets'));
    }

    /**
     * @param array<string, mixed> $body
     * @return array<array-key, mixed>
     */
    private function execute(array $body): array
    {
        $response = $this->client->search(['index' => $this->index->alias(), 'body' => $body]);

        if (! $response instanceof Elasticsearch) {
            throw new LogicException('Expected a synchronous Elasticsearch response.');
        }

        return $response->asArray();
    }
}

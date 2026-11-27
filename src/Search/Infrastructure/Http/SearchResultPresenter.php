<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Http;

use App\Search\Domain\Result\FacetValue;
use App\Search\Domain\Result\ProductHit;
use App\Search\Domain\Result\SearchResult;
use App\Search\Domain\Result\SuggestedProduct;
use App\Search\Domain\Result\Suggestions;
use App\Shared\Domain\Money;

/**
 * Turns read models into the public JSON shape of the API.
 */
final class SearchResultPresenter
{
    /**
     * @return array{data: list<array<string, mixed>>, facets: array<string, list<array<string, mixed>>>, meta: array<string, mixed>}
     */
    public static function result(SearchResult $result, int $page, int $perPage, float $serverMs): array
    {
        $facets = [];
        foreach ($result->facets as $facet) {
            $facets[$facet->name->value] = array_map(self::facetValue(...), $facet->values);
        }

        return [
            'data' => array_map(self::product(...), $result->products),
            'facets' => $facets,
            'meta' => [
                'total' => $result->total,
                'total_is_exact' => $result->totalIsExact,
                'page' => $page,
                'per_page' => $perPage,
                'fuzzy' => $result->fuzzy,
                'took_ms' => $result->tookMs,
                'server_ms' => round($serverMs, 1),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function suggestions(Suggestions $suggestions): array
    {
        return [
            'products' => array_map(static fn (SuggestedProduct $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'brand' => $product->brand,
                'price' => $product->price->euros(),
            ], $suggestions->products),
            'brands' => array_map(self::facetValue(...), $suggestions->brands),
            'categories' => array_map(self::facetValue(...), $suggestions->categories),
            'took_ms' => $suggestions->tookMs,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function product(ProductHit $hit): array
    {
        return [
            'id' => $hit->id,
            'sku' => $hit->sku,
            'name' => $hit->name,
            'name_highlighted' => $hit->highlightedName,
            'brand' => ['slug' => $hit->brand->slug, 'name' => $hit->brand->name],
            'category' => ['slug' => $hit->category->slug, 'name' => $hit->category->name],
            'color' => $hit->color,
            'material' => $hit->material,
            'price' => $hit->price->euros(),
            'currency' => Money::CURRENCY,
            'in_stock' => $hit->inStock(),
            'stock' => $hit->stock,
            'rating' => $hit->rating,
            'review_count' => $hit->reviewCount,
            'score' => $hit->score,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function facetValue(FacetValue $value): array
    {
        $presented = [
            'value' => $value->value,
            'label' => $value->label,
            'count' => $value->count,
            'selected' => $value->selected,
        ];

        if ($value->from !== null || $value->to !== null) {
            $presented['from'] = $value->from?->euros();
            $presented['to'] = $value->to?->euros();
        }

        return $presented;
    }
}

<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Http;

use App\Search\Application\SearchProducts\SearchProducts;
use App\Search\Domain\Criteria\FacetSelection;
use App\Search\Domain\Criteria\Page;
use App\Search\Domain\Criteria\PriceRange;
use App\Search\Domain\Criteria\SearchCriteria;
use App\Search\Domain\Criteria\Sort;
use App\Shared\Domain\Locale;
use App\Shared\Domain\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SearchRequest extends FormRequest
{
    private const array FACETS = ['department', 'category', 'brand', 'color', 'material'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:'.SearchCriteria::MAX_TEXT_LENGTH],
            'locale' => ['sometimes', Rule::in(Locale::codes())],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0'],
            'in_stock' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in(Sort::values())],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.Page::MAX_SIZE],
            'debug' => ['sometimes', 'boolean'],
        ];

        foreach (self::FACETS as $facet) {
            $rules[$facet] = ['sometimes', 'array', 'max:50'];
            $rules["{$facet}.*"] = ['string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'];
        }

        return $rules;
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $min = $this->input('price_min');
                $max = $this->input('price_max');

                if (is_numeric($min) && is_numeric($max) && (float) $min > (float) $max) {
                    $validator->errors()->add('price_min', 'The minimum price must not be above the maximum.');
                }

                if ($this->integer('page', 1) * $this->integer('per_page', Page::DEFAULT_SIZE) > Page::MAX_REACHABLE_RESULTS) {
                    $validator->errors()->add('page', sprintf('Only the first %d results can be paged through. Narrow the search instead.', Page::MAX_REACHABLE_RESULTS));
                }
            },
        ];
    }

    public function toSearchProducts(): SearchProducts
    {
        return new SearchProducts(SearchCriteria::create(
            text: $this->string('q')->toString(),
            locale: Locale::from($this->string('locale', Locale::default()->value)->toString()),
            selection: FacetSelection::of(
                departments: $this->strings('department'),
                categories: $this->strings('category'),
                brands: $this->strings('brand'),
                colors: $this->strings('color'),
                materials: $this->strings('material'),
            ),
            price: PriceRange::between($this->money('price_min'), $this->money('price_max')),
            inStockOnly: $this->boolean('in_stock'),
            sort: Sort::from($this->string('sort', Sort::Relevance->value)->toString()),
            page: Page::of($this->integer('page', 1), $this->integer('per_page', Page::DEFAULT_SIZE)),
        ));
    }

    public function wantsDebug(): bool
    {
        return $this->boolean('debug');
    }

    /**
     * @return list<string>
     */
    private function strings(string $key): array
    {
        $values = $this->input($key, []);

        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }

    private function money(string $key): ?Money
    {
        $value = $this->input($key);

        return is_numeric($value) ? Money::fromEuros((float) $value) : null;
    }
}

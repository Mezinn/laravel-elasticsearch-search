<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Http;

use App\Search\Application\SuggestProducts\SuggestProducts;
use App\Shared\Domain\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AutocompleteRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:'.SuggestProducts::MIN_PREFIX_LENGTH, 'max:'.SuggestProducts::MAX_PREFIX_LENGTH],
            'locale' => ['sometimes', Rule::in(Locale::codes())],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.SuggestProducts::MAX_LIMIT],
        ];
    }

    public function toSuggestProducts(): SuggestProducts
    {
        return new SuggestProducts(
            prefix: $this->string('q')->toString(),
            locale: Locale::from($this->string('locale', Locale::default()->value)->toString()),
            limit: max(1, $this->integer('limit', 8)),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Http;

use App\Search\Application\SuggestProducts\SuggestProductsHandler;
use Illuminate\Http\JsonResponse;

final readonly class AutocompleteController
{
    public function __construct(private SuggestProductsHandler $suggest) {}

    public function __invoke(AutocompleteRequest $request): JsonResponse
    {
        return new JsonResponse(SearchResultPresenter::suggestions(($this->suggest)($request->toSuggestProducts())));
    }
}

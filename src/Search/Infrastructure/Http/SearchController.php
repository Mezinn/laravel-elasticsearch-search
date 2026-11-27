<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Http;

use App\Search\Application\SearchProducts\SearchProductsHandler;
use App\Search\Domain\Criteria\MatchMode;
use App\Search\Infrastructure\Elasticsearch\ElasticsearchProductSearchEngine;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;

final readonly class SearchController
{
    public function __construct(
        private SearchProductsHandler $search,
        private ElasticsearchProductSearchEngine $engine,
        private Repository $config,
    ) {}

    public function __invoke(SearchRequest $request): JsonResponse
    {
        $started = hrtime(true);
        $query = $request->toSearchProducts();
        $criteria = $query->criteria;
        $result = ($this->search)($query);

        $payload = SearchResultPresenter::result(
            $result,
            $criteria->page()->number(),
            $criteria->page()->size(),
            (hrtime(true) - $started) / 1e6,
        );

        // The Elasticsearch request behind the results; handy for tuning relevance, never in production.
        if ($request->wantsDebug() && $this->config->get('app.debug') === true) {
            $payload['debug'] = ['request' => $this->engine->request($criteria, $result->fuzzy ? MatchMode::Fuzzy : MatchMode::Exact)->build()];
        }

        return new JsonResponse($payload);
    }
}

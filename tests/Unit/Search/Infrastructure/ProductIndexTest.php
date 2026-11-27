<?php

declare(strict_types=1);

use App\Search\Infrastructure\Elasticsearch\ProductIndex;

function productIndex(): ProductIndex
{
    return new ProductIndex(
        alias: 'products',
        shards: 1,
        replicas: 0,
        synonyms: ['en' => ['sofa, couch'], 'de' => [], 'pl' => []],
        germanCompoundWords: ['schuhe'],
    );
}

/**
 * @return list<string>
 */
function referencedAnalyzers(array $mapping): array
{
    $found = [];
    array_walk_recursive($mapping, static function (mixed $value, string|int $key) use (&$found): void {
        if (in_array($key, ['analyzer', 'search_analyzer'], true) && is_string($value)) {
            $found[] = $value;
        }
    });

    return array_values(array_unique($found));
}

it('only references analyzers it defines', function (): void {
    $defined = array_keys(productIndex()->settings()['analysis']['analyzer']);

    expect(array_diff(referencedAnalyzers(productIndex()->mappings()), $defined))->toBe([]);
});

it('keeps synonyms out of index-time analyzers', function (): void {
    $analyzers = productIndex()->settings()['analysis']['analyzer'];
    $withSynonyms = array_keys(array_filter(
        $analyzers,
        static fn (array $analyzer): bool => array_filter($analyzer['filter'], static fn (string $f): bool => str_ends_with($f, '_synonyms')) !== [],
    ));

    expect($withSynonyms)->toBe(['en_search', 'de_search', 'pl_search']);
});

it('maps every locale and rejects unknown fields', function (): void {
    $mappings = productIndex()->mappings();

    expect($mappings['dynamic'])->toBe('strict')
        ->and(array_keys($mappings['properties']['name']['properties']))->toBe(['en', 'de', 'pl'])
        ->and($mappings['properties']['name']['properties']['pl']['fields'])->toHaveKeys(['autocomplete', 'folded'])
        ->and($mappings['properties']['description']['properties']['en'])->not->toHaveKey('fields');
});

it('passes the configured synonyms and compound words through', function (): void {
    $filters = productIndex()->settings()['analysis']['filter'];

    expect($filters['en_synonyms']['synonyms'])->toBe(['sofa, couch'])
        ->and($filters['de_decompounder']['word_list'])->toBe(['schuhe']);
});

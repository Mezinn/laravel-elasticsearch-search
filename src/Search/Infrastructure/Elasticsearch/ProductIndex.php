<?php

declare(strict_types=1);

namespace App\Search\Infrastructure\Elasticsearch;

use App\Shared\Domain\Locale;
use App\Shared\Infrastructure\Elasticsearch\Index\IndexDefinition;

/**
 * Settings and mapping of the products index.
 *
 * Every language gets an index-time and a search-time analyzer; only the search one has
 * synonyms, since synonym_graph output can't be indexed correctly. Names also get an edge
 * n-gram subfield for search-as-you-type.
 */
final readonly class ProductIndex implements IndexDefinition
{
    /**
     * @param array<string, list<string>> $synonyms locale => Solr-format rules
     * @param list<string> $germanCompoundWords
     */
    public function __construct(
        private string $alias,
        private int $shards,
        private int $replicas,
        private array $synonyms,
        private array $germanCompoundWords,
    ) {}

    public function alias(): string
    {
        return $this->alias;
    }

    public function replicas(): int
    {
        return $this->replicas;
    }

    public function settings(): array
    {
        return [
            'number_of_shards' => $this->shards,
            'number_of_replicas' => $this->replicas,
            'max_ngram_diff' => 18,
            'analysis' => [
                'filter' => [
                    'en_stop' => ['type' => 'stop', 'stopwords' => '_english_'],
                    'en_stemmer' => ['type' => 'stemmer', 'language' => 'light_english'],
                    'en_possessive' => ['type' => 'stemmer', 'language' => 'possessive_english'],
                    'en_synonyms' => $this->synonymFilter(Locale::English),
                    'de_stop' => ['type' => 'stop', 'stopwords' => '_german_'],
                    'de_stemmer' => ['type' => 'stemmer', 'language' => 'light_german'],
                    'de_decompounder' => [
                        'type' => 'dictionary_decompounder',
                        'word_list' => $this->germanCompoundWords,
                        'min_subword_size' => 3,
                        'only_longest_match' => true,
                    ],
                    'de_synonyms' => $this->synonymFilter(Locale::German),
                    'pl_stop' => ['type' => 'polish_stop'],
                    'pl_synonyms' => $this->synonymFilter(Locale::Polish),
                    'autocomplete_ngram' => ['type' => 'edge_ngram', 'min_gram' => 2, 'max_gram' => 20],
                ],
                'analyzer' => [
                    'en_index' => self::chain('en_possessive', 'lowercase', 'asciifolding', 'en_stop', 'en_stemmer'),
                    'en_search' => self::chain('en_possessive', 'lowercase', 'asciifolding', 'en_synonyms', 'en_stop', 'en_stemmer'),
                    // Decompounding runs before normalisation so the word list can keep its umlauts.
                    'de_index' => self::chain('lowercase', 'de_decompounder', 'de_stop', 'german_normalization', 'de_stemmer'),
                    'de_search' => self::chain('lowercase', 'de_synonyms', 'de_decompounder', 'de_stop', 'german_normalization', 'de_stemmer'),
                    // polish_stop and polish_stem come from the analysis-stempel plugin.
                    'pl_index' => self::chain('lowercase', 'pl_stop', 'polish_stem'),
                    'pl_search' => self::chain('lowercase', 'pl_synonyms', 'pl_stop', 'polish_stem'),
                    // Polish is often typed without diacritics. Stempel needs them, so the folded
                    // variant lives in its own, unstemmed subfield.
                    'folded' => self::chain('lowercase', 'asciifolding'),
                    'autocomplete_index' => self::chain('lowercase', 'asciifolding', 'autocomplete_ngram'),
                    'autocomplete_search' => self::chain('lowercase', 'asciifolding'),
                ],
                'normalizer' => [
                    'lowercase' => ['type' => 'custom', 'filter' => ['lowercase', 'asciifolding']],
                ],
            ],
        ];
    }

    public function mappings(): array
    {
        $autocomplete = ['autocomplete' => ['type' => 'text', 'analyzer' => 'autocomplete_index', 'search_analyzer' => 'autocomplete_search']];

        return [
            // A field the mapping doesn't know is a bug in ProductDocument, not something to guess.
            'dynamic' => 'strict',
            'properties' => [
                'id' => ['type' => 'long'],
                'sku' => ['type' => 'keyword', 'normalizer' => 'lowercase'],
                'name' => self::localized($autocomplete),
                'description' => self::localized([]),
                'brand' => ['properties' => [
                    'slug' => ['type' => 'keyword'],
                    'name' => ['type' => 'text', 'analyzer' => 'folded', 'fields' => [...$autocomplete, 'raw' => ['type' => 'keyword']]],
                ]],
                'category' => ['properties' => [
                    'slug' => ['type' => 'keyword'],
                    'department' => ['type' => 'keyword'],
                    'name' => self::localized([]),
                ]],
                'color' => ['type' => 'keyword'],
                'material' => ['type' => 'keyword'],
                'price' => ['type' => 'scaled_float', 'scaling_factor' => 100],
                'stock' => ['type' => 'integer'],
                'in_stock' => ['type' => 'boolean'],
                'rating' => ['type' => 'half_float'],
                'review_count' => ['type' => 'integer'],
                'sales_count' => ['type' => 'integer'],
                'created_at' => ['type' => 'date'],
            ],
        ];
    }

    /**
     * @return array{type: string, synonyms: list<string>, lenient: bool}
     */
    private function synonymFilter(Locale $locale): array
    {
        return ['type' => 'synonym_graph', 'synonyms' => $this->synonyms[$locale->value] ?? [], 'lenient' => true];
    }

    /**
     * @return array{type: string, tokenizer: string, filter: list<string>}
     */
    private static function chain(string ...$filters): array
    {
        return ['type' => 'custom', 'tokenizer' => 'standard', 'filter' => array_values($filters)];
    }

    /**
     * @param array<string, mixed> $subfields
     * @return array{properties: array<string, array<string, mixed>>}
     */
    private static function localized(array $subfields): array
    {
        $properties = [];

        foreach (Locale::cases() as $locale) {
            $fields = $locale === Locale::Polish ? [...$subfields, 'folded' => ['type' => 'text', 'analyzer' => 'folded']] : $subfields;

            $properties[$locale->value] = array_filter([
                'type' => 'text',
                'analyzer' => "{$locale->value}_index",
                'search_analyzer' => "{$locale->value}_search",
                'fields' => $fields === [] ? null : $fields,
            ], static fn (mixed $value): bool => $value !== null);
        }

        return ['properties' => $properties];
    }
}

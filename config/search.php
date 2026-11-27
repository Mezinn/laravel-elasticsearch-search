<?php

declare(strict_types=1);

return [
    'products' => [
        'alias' => 'products',
        'shards' => (int) env('SEARCH_PRODUCTS_SHARDS', 1),
        'replicas' => (int) env('SEARCH_PRODUCTS_REPLICAS', 0),
        // Products per _bulk request during a rebuild.
        'batch_size' => 2000,
        // Old versions kept after a rebuild, so there is something to roll back to.
        'keep_previous' => 1,
    ],

    /*
     * Search-time synonyms, applied through synonym_graph in the *_search analyzers only, so
     * multi-word synonyms work. Changing them needs a reindex into a fresh index, which is
     * zero-downtime anyway.
     */
    'synonyms' => [
        'en' => [
            'tv, television',
            'laptop, notebook',
            'headphones, headset, earphones',
            'earbuds, in-ear headphones',
            'mobile phone, cell phone, smartphone',
            'sneakers, trainers',
            'hoodie, hooded sweatshirt',
            'sofa, couch, settee',
            'fridge, refrigerator',
            'vacuum, hoover',
            'bike, bicycle',
            'e-bike, electric bike',
            'drill, drill driver',
        ],
        'de' => [
            'handy, smartphone',
            'fernseher, tv',
            'laptop, notebook',
            'couch, sofa',
            'sneaker, turnschuhe',
            'hoodie, kapuzenpullover',
            'fahrrad, rad, bike',
            'staubsaugerroboter, saugroboter',
            'bohrmaschine, bohrschrauber',
        ],
        'pl' => [
            'telewizor, tv',
            'laptop, notebook',
            'smartfon, telefon, komórka',
            'kanapa, sofa',
            'adidasy, sneakersy',
            'rower, bicykl',
            'odkurzacz automatyczny, robot sprzątający',
        ],
    ],

    /*
     * German compounds are split against this list, so "Schuhe" finds "Laufschuhe". A
     * hyphenation grammar is more general; a short domain list is predictable and enough
     * for a catalogue with a known vocabulary.
     */
    'german_compound_words' => [
        'schuhe', 'schuh', 'stiefel', 'jacke', 'jeans', 'shirt', 'pullover',
        'kopfhörer', 'lautsprecher', 'fernseher', 'uhr', 'tracker',
        'maschine', 'kaffee', 'filter', 'pfanne', 'topf', 'kocher', 'sauger', 'roboter', 'kühlschrank',
        'rucksack', 'zelt', 'rad', 'fahrrad', 'bike', 'matte', 'hantel', 'band',
        'sofa', 'stuhl', 'tisch', 'schreibtisch', 'lampe', 'leuchte', 'bank', 'liege',
        'bohr', 'schrauber', 'säge', 'schleifer', 'rasen', 'mäher', 'garten', 'möbel',
        'lauf', 'wander', 'winter', 'regen', 'daunen', 'sport', 'kinder', 'familien', 'büro',
        'akku', 'benzin', 'sonnen', 'wasser', 'milch',
    ],
];

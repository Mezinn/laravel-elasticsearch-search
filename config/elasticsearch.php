<?php

declare(strict_types=1);

return [
    'hosts' => explode(',', (string) env('ELASTICSEARCH_HOSTS', 'http://localhost:9200')),

    // Prepended to every index and alias. Tests use it to stay out of the way of real data.
    'prefix' => (string) env('ELASTICSEARCH_INDEX_PREFIX', ''),
];

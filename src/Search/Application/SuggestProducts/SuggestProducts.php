<?php

declare(strict_types=1);

namespace App\Search\Application\SuggestProducts;

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Locale;

final readonly class SuggestProducts
{
    public const int MIN_PREFIX_LENGTH = 2;

    public const int MAX_PREFIX_LENGTH = 100;

    public const int MAX_LIMIT = 20;

    /**
     * @param positive-int $limit
     */
    public function __construct(
        public string $prefix,
        public Locale $locale,
        public int $limit = 8,
    ) {
        $length = mb_strlen(trim($prefix));

        if ($length < self::MIN_PREFIX_LENGTH || $length > self::MAX_PREFIX_LENGTH) {
            throw new InvalidValue(sprintf('The prefix must be %d to %d characters.', self::MIN_PREFIX_LENGTH, self::MAX_PREFIX_LENGTH));
        }

        if ($limit > self::MAX_LIMIT) {
            throw new InvalidValue(sprintf('At most %d suggestions can be requested.', self::MAX_LIMIT));
        }
    }
}

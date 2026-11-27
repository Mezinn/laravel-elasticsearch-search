<?php

declare(strict_types=1);

namespace App\Shared\Domain;

enum Locale: string
{
    case English = 'en';
    case German = 'de';
    case Polish = 'pl';

    public static function default(): self
    {
        return self::English;
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_map(static fn (self $locale): string => $locale->value, self::cases());
    }
}

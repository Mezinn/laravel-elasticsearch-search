<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * A text in every supported locale.
 */
final readonly class LocalizedText
{
    /**
     * @param array{en: non-empty-string, de: non-empty-string, pl: non-empty-string} $translations
     */
    private function __construct(private array $translations) {}

    /**
     * @param array<array-key, mixed> $translations
     */
    public static function fromArray(array $translations): self
    {
        return new self([
            'en' => self::translation($translations, Locale::English),
            'de' => self::translation($translations, Locale::German),
            'pl' => self::translation($translations, Locale::Polish),
        ]);
    }

    public function in(Locale $locale): string
    {
        return $this->translations[$locale->value];
    }

    /**
     * @return array{en: non-empty-string, de: non-empty-string, pl: non-empty-string}
     */
    public function toArray(): array
    {
        return $this->translations;
    }

    public function equals(self $other): bool
    {
        return $this->translations === $other->translations;
    }

    /**
     * @param array<array-key, mixed> $translations
     * @return non-empty-string
     */
    private static function translation(array $translations, Locale $locale): string
    {
        $text = $translations[$locale->value] ?? null;

        if (! is_string($text) || trim($text) === '') {
            throw new InvalidValue(sprintf('Missing "%s" translation.', $locale->value));
        }

        return $text;
    }
}

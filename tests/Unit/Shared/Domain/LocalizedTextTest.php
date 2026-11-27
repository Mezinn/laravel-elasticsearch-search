<?php

declare(strict_types=1);

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\Locale;
use App\Shared\Domain\LocalizedText;

it('returns the text for a locale', function (): void {
    $text = LocalizedText::fromArray(['en' => 'Headphones', 'de' => 'Kopfhörer', 'pl' => 'Słuchawki']);

    expect($text->in(Locale::German))->toBe('Kopfhörer')
        ->and($text->toArray())->toBe(['en' => 'Headphones', 'de' => 'Kopfhörer', 'pl' => 'Słuchawki']);
});

it('drops locales it does not support', function (): void {
    $text = LocalizedText::fromArray(['en' => 'Sofa', 'de' => 'Sofa', 'pl' => 'Sofa', 'fr' => 'Canapé']);

    expect($text->toArray())->toHaveKeys(['en', 'de', 'pl'])->not->toHaveKey('fr');
});

it('requires every supported locale', function (array $translations): void {
    LocalizedText::fromArray($translations);
})->with([
    'missing' => [['en' => 'Sofa', 'de' => 'Sofa']],
    'blank' => [['en' => 'Sofa', 'de' => ' ', 'pl' => 'Sofa']],
    'not a string' => [['en' => 'Sofa', 'de' => 'Sofa', 'pl' => 42]],
])->throws(InvalidValue::class);

it('compares by value', function (): void {
    $a = LocalizedText::fromArray(['en' => 'A', 'de' => 'A', 'pl' => 'A']);
    $b = LocalizedText::fromArray(['en' => 'A', 'de' => 'A', 'pl' => 'A']);
    $c = LocalizedText::fromArray(['en' => 'A', 'de' => 'B', 'pl' => 'A']);

    expect($a->equals($b))->toBeTrue()->and($a->equals($c))->toBeFalse();
});

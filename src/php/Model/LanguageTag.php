<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class LanguageTag
{
    public const array SUPPORTED_FALLBACKS = [
        'bg', 'hr', 'cs', 'da', 'nl', 'en', 'et', 'fi', 'fr', 'de', 'el', 'hu', 'ga', 'it', 'lv', 'lt',
        'mt', 'pl', 'pt', 'ro', 'sk', 'sl', 'es', 'sv',
    ];

    public function __construct(public string $value)
    {
        if (preg_match('/^[A-Za-z]{2,8}(?:[-_][A-Za-z0-9]{1,8})*$/D', $value) !== 1) {
            throw new DecodeError('Invalid language tag.');
        }
    }

    public function normalized(): string
    {
        return strtolower(str_replace('_', '-', $this->value));
    }

    public function base(): string
    {
        return explode('-', $this->normalized(), 2)[0];
    }

    public static function fallback(string $value): self
    {
        if (!in_array($value, self::SUPPORTED_FALLBACKS, true)) {
            throw new DecodeError('Unsupported fallback language.');
        }
        return new self($value);
    }
}

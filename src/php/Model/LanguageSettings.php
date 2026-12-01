<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class LanguageSettings
{
    public function __construct(public LanguageMode $mode, public LanguageTag $fallback)
    {
        if (!in_array($fallback->value, LanguageTag::SUPPORTED_FALLBACKS, true)) {
            throw new DecodeError('Unsupported fallback language.');
        }
    }
}

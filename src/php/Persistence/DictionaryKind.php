<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

enum DictionaryKind: string
{
    case Configuration = 'configurations';
    case Placement = 'placements';
    case TextTemplate = 'text_templates';

    public function memberName(): string
    {
        return match ($this) {
            self::Configuration => 'configurations', self::Placement => 'placements',
            self::TextTemplate => 'textTemplates',
        };
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Admin;

enum ContentSort: string
{
    case Added = 'ADDED_ORDER';
    case Type = 'CONTENT_TYPE';
    case Disclosure = 'DISCLOSURE_TYPE';
    case Page = 'PAGE_URL';
    public function column(): string
    {
        return match ($this) {
            self::Added=>'c.id',self::Type=>'c.content_type',self::Disclosure=>'c.disclosure_type',self::Page=>'p.page_url'
        };
    }
}

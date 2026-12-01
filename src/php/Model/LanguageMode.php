<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

enum LanguageMode: string
{
    case VisitorPreferred = 'visitor_preferred';
    case ServerPreferred = 'server_preferred';
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Backend;

enum Endpoint: string
{
    case Pull = '/cms-integrations/pull-synchronization';
    case Renderer = '/cms-integrations/render-script';
    case Push = '/cms-integrations/push-api';
    case PushEnabled = '/cms-integrations/push-api/enabled';
    case Language = '/cms-integrations/visitor-disclosure-language-settings';
}

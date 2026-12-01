<?php

declare(strict_types=1);

namespace VeraTag\Grav\Backend;

enum StatusSource: string
{
    case Local = 'local-plugin';
    case Backend = 'remote-backend-response';
    case Http = 'remote-http-protocol';
}

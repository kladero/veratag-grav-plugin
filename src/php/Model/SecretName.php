<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

enum SecretName: string
{
    case ApiKey = 'api_key';
    case PushSecret = 'push_secret';
}

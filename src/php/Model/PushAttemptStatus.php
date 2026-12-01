<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

enum PushAttemptStatus: string
{
    case Success = 'SUCCESS';
    case Failure = 'FAILURE';
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Host;

final class RequestError extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status)
    {
        parent::__construct($message);
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Backend;

final readonly class HttpResult
{
    public function __construct(public int $code, public string $statusText, public string $body)
    {
    }

    public function ok(): bool
    {
        return $this->code >= 200 && $this->code < 300;
    }
}

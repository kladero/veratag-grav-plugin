<?php

declare(strict_types=1);

namespace VeraTag\Grav\Backend;

final class BackendFailure extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly StatusSource $source,
        public readonly int $httpCode = 0,
        public readonly string $httpText = '',
        public readonly ?string $backendStatus = null
    ) {
        parent::__construct($message);
    }

    public function adminStatus(): int
    {
        if ($this->source === StatusSource::Local) {
            return 400;
        }
        return $this->httpCode >= 400 && $this->httpCode <= 599 ? $this->httpCode : 502;
    }
}

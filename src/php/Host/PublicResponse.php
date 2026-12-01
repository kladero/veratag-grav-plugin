<?php

declare(strict_types=1);

namespace VeraTag\Grav\Host;

use VeraTag\Grav\Model\{JsonEncoder, JsonObject};

final readonly class PublicResponse
{
    public function __construct(
        public int $status,
        public string $contentType,
        public string $body,
        public string $cacheControl = 'private, no-store'
    ) {
    }

    public static function json(int $status, JsonObject $value): self
    {
        return new self($status, 'application/json; charset=utf-8', (new JsonEncoder())->encode($value));
    }
}

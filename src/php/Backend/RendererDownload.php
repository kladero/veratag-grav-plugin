<?php

declare(strict_types=1);

namespace VeraTag\Grav\Backend;

use VeraTag\Grav\Model\RendererBytes;

final readonly class RendererDownload
{
    public function __construct(
        public RendererBytes $bytes,
        public int $httpCode,
        public string $httpText,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Serving;

use VeraTag\Grav\Model\JsonObject;
use VeraTag\Grav\Model\RendererRequirement;

final readonly class PageDisclosure
{
    /** @param list<RendererRequirement> $renderers */
    public function __construct(public JsonObject $payload, public array $renderers)
    {
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class JsonList
{
    /** @param list<JsonObject|JsonList|string|int|float|bool|null> $values */
    public function __construct(public array $values)
    {
    }
}

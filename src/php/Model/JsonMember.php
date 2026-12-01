<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class JsonMember
{
    public function __construct(public string $name, public JsonObject|JsonList|string|int|float|bool|null $value)
    {
    }
}

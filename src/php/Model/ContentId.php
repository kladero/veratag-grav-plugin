<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class ContentId
{
    public function __construct(public string $value)
    {
        if (trim($value) === '') {
            throw new DecodeError('Empty content identifier.');
        }
    }
}

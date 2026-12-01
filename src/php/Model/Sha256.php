<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class Sha256
{
    public function __construct(public string $value)
    {
        if (preg_match('/^[a-f0-9]{64}$/D', $value) !== 1) {
            throw new DecodeError('Invalid SHA-256 digest.');
        }
    }
}

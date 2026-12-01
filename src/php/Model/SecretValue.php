<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class SecretValue
{
    public function __construct(#[\SensitiveParameter] public string $value)
    {
        if (trim($value) === '' || preg_match('/[\x00-\x1f\x7f]/', $value) === 1) {
            throw new DecodeError('Credential must be nonempty and contain no control characters.');
        }
    }
}

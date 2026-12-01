<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class RendererBytes
{
    public function __construct(public string $value)
    {
        if (strlen($value) > 1048576 || trim($value) === '') {
            throw new DecodeError('Renderer must be nonblank and at most one MiB.');
        }
    }

    public function sha256(): Sha256
    {
        return new Sha256(hash('sha256', $this->value));
    }
}

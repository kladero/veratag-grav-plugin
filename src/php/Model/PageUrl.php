<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class PageUrl
{
    public function __construct(public string $value)
    {
        if (trim($value) === '' || preg_match('/[\x00-\x20\x7f]/', $value) === 1) {
            throw new DecodeError('Invalid page URL.');
        }
    }
}

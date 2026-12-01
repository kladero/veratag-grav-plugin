<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class RendererRequirement
{
    public function __construct(public string $fileName, public string $version)
    {
        if (
            preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.js$/D', $fileName) !== 1
            || str_contains($fileName, '..') || trim($version) === ''
            || array_intersect(explode('.', strtolower($fileName)), ['asp','aspx','cgi','phtml','phar','php','php3','php4','php5','php7','php8','pl','py','shtml']) !== []
        ) {
            throw new DecodeError('Invalid renderer requirement.');
        }
    }
}

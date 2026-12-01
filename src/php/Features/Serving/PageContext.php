<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Serving;

use VeraTag\Grav\Model\DecodeError;

final readonly class PageContext
{
    public string $url;
    public string $path;
    public function __construct(
        public string $site,
        string $requestUri,
        public string $serverLanguage,
        public string $acceptLanguage
    ) {
        $parts = parse_url($site);
        if (
            $parts === false || !isset($parts['scheme'], $parts['host'])
            || !in_array($parts['scheme'], ['http', 'https'], true) || !str_starts_with($requestUri, '/')
            || str_starts_with($requestUri, '//')
        ) {
            throw new DecodeError('Invalid canonical site or request URL.');
        }
        $this->url = $parts['scheme'] . '://' . $parts['host']
            . (isset($parts['port']) ? ':' . $parts['port'] : '') . $requestUri;
        $path = parse_url($this->url, PHP_URL_PATH);
        if (!is_string($path)) {
            throw new DecodeError('Invalid page path.');
        }
        $this->path = $path;
    }
}

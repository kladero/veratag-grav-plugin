<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Serving;

final class PageMatcher
{
    public function matches(PageContext $page, string $reference): bool
    {
        $normalized = $this->normalize($reference);
        return $normalized !== '' && in_array($normalized, [
            $this->normalize($page->url), $this->normalize($page->path),
        ], true);
    }

    private function normalize(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $parts = parse_url($value);
        if ($parts === false) {
            return '';
        }
        $path = $parts['path'] ?? '';
        $base = isset($parts['host'])
            ? strtolower($parts['scheme'] ?? 'http') . '://' . strtolower($parts['host'])
                . (isset($parts['port']) ? ':' . $parts['port'] : '') . $path
            : ($path !== '' ? $path : $value);
        $normalized = rtrim($base, '/');
        return $normalized === '' ? '/' : $normalized;
    }
}

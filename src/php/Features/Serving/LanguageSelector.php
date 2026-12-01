<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Serving;

use VeraTag\Grav\Model\LanguageMode;
use VeraTag\Grav\Model\LanguageSettings;

final class LanguageSelector
{
    /** @return list<string> */
    public function candidates(PageContext $page, LanguageSettings $settings): array
    {
        if ($settings->mode === LanguageMode::ServerPreferred) {
            return $page->serverLanguage === '' ? [] : [$page->serverLanguage];
        }
        $weighted = [];
        foreach (explode(',', $page->acceptLanguage) as $index => $range) {
            $segments = explode(';', trim($range));
            $tag = trim($segments[0]);
            if ($tag === '' || $tag === '*') {
                continue;
            }
            $quality = 1.0;
            foreach (array_slice($segments, 1) as $segment) {
                $segment = trim($segment);
                if (str_starts_with(strtolower($segment), 'q=') && is_numeric(substr($segment, 2))) {
                    $quality = (float) substr($segment, 2);
                    break;
                }
            }
            if ($quality > 0) {
                $weighted[] = ['tag' => str_replace('-', '_', $tag), 'quality' => $quality, 'index' => $index];
            }
        }
        usort($weighted, static fn (array $a, array $b): int =>
            [$b['quality'], $a['index']] <=> [$a['quality'], $b['index']]);
        return array_values(array_unique(array_column($weighted, 'tag')));
    }

    /**
     * @param list<string> $available
     * @param list<string> $preferred
     */
    public function select(array $available, array $preferred, string $fallback): ?string
    {
        $default = $this->match($available, $fallback);
        if ($default === null) {
            return null;
        }
        foreach ($preferred as $language) {
            $matched = $this->match($available, $language);
            if ($matched !== null) {
                return $matched;
            }
        }
        return $default;
    }

    /** @param list<string> $available */
    private function match(array $available, string $requested): ?string
    {
        $requested = trim($requested);
        if ($requested === '') {
            return null;
        }
        if (in_array($requested, $available, true)) {
            return $requested;
        }
        $normalized = strtolower(str_replace('_', '-', $requested));
        foreach ($available as $language) {
            if (strtolower(str_replace('_', '-', $language)) === $normalized) {
                return $language;
            }
        }
        $requestedBase = explode('-', str_replace('_', '-', $requested), 2)[0];
        $base = strtolower($requestedBase);
        if ($base === $normalized) {
            return null;
        }
        if (in_array($requestedBase, $available, true)) {
            return $requestedBase;
        }
        foreach ($available as $language) {
            if (strtolower($language) === $base) {
                return $language;
            }
        }
        foreach ($available as $language) {
            if (explode('-', strtolower(str_replace('_', '-', $language)), 2)[0] === $base) {
                return $language;
            }
        }
        return null;
    }
}

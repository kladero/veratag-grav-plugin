<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Serving;

use VeraTag\Grav\Model\JsonEncoder;

final class HtmlInjector
{
    /** @param list<string> $scriptUrls */
    public function inject(string $html, PageDisclosure $payload, array $scriptUrls): string
    {
        $pattern = <<<'REGEX'
~<!--.*?-->|<(script|style|textarea|title)\b(?:[^>"']|"[^"]*"|'[^']*')*>.*?</\1\s*>|</(?:head|body)\s*>|<(?:[^>"']|"[^"]*"|'[^']*')*>~is
REGEX;
        if (preg_match_all($pattern, $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) === false) {
            return $html;
        }
        $head = null;
        $body = null;
        foreach ($matches as $match) {
            [$token, $offset] = $match[0];
            if (preg_match('~^<script\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*\sid\s*=\s*["\']disclosure-data["\']~i', $token) === 1) {
                return $html;
            }
            if (preg_match('~^</head\s*>$~i', $token) === 1 && $head === null) {
                $head = $offset;
            }
            if (preg_match('~^</body\s*>$~i', $token) === 1) {
                $body = $offset;
            }
        }
        if ($head === null) {
            return $html;
        }
        if ($body !== null && $body > $head) {
            $scripts = '';
            foreach (array_unique($scriptUrls) as $url) {
                $scripts .= '<script src="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"></script>' . "\n";
            }
            $html = substr_replace($html, $scripts, $body, 0);
        }
        return substr_replace($html, '<script type="application/json" id="disclosure-data">'
            . (new JsonEncoder())->encode($payload->payload) . '</script>' . "\n", $head, 0);
    }
}

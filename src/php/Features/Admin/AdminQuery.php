<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Admin;

use VeraTag\Grav\Model\DecodeError;

final readonly class AdminQuery
{
    /** @param array<string, string|list<string>> $values */
    private function __construct(private array $values)
    {
    }
    /** @param array<array-key, mixed> $native Native PSR query boundary. */
    public static function decode(array $native): self
    {
        $values = [];
        foreach ($native as $key => $value) {
            if (!is_string($key)) {
                throw new DecodeError('Invalid query name.');
            }
            if (is_string($value)) {
                $values[$key] = $value;
                continue;
            }
            if (!is_array($value) || !array_is_list($value)) {
                throw new DecodeError('Invalid query value.');
            }
            $list = [];
            foreach ($value as $element) {
                if (!is_string($element)) {
                    throw new DecodeError('Invalid query list.');
                } $list[] = $element;
            }
            $values[$key] = $list;
        }
        return new self($values);
    }
    public function text(string $key, string $default = ''): string
    {
        $v = $this->values[$key] ?? $default;
        if (!is_string($v)) {
            throw new DecodeError('Expected query string: ' . $key);
        }
        return $v;
    }
    /** @return list<string> */
    public function list(string $key): array
    {
        $v = $this->values[$key] ?? [];
        if (!is_array($v)) {
            throw new DecodeError('Expected query list: ' . $key);
        }
        return $v;
    }
    public function positive(string $key, int $default, int $max): int
    {
        $s = $this->text($key, (string)$default);
        if (preg_match('/^[1-9][0-9]*$/D', $s) !== 1 || strlen($s) > 10) {
            throw new DecodeError('Invalid positive integer: ' . $key);
        }
        return min((int)$s, $max);
    }
}

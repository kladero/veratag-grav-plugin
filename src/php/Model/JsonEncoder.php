<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final class JsonEncoder
{
    public function encode(JsonObject|JsonList|string|int|float|bool|null $value): string
    {
        if ($value instanceof JsonObject) {
            $members = [];
            foreach ($value->members as $member) {
                $members[] = $this->encode($member->name) . ':' . $this->encode($member->value);
            }
            return '{' . implode(',', $members) . '}';
        }
        if ($value instanceof JsonList) {
            return '[' . implode(',', array_map($this->encode(...), $value->values)) . ']';
        }
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP
            | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRESERVE_ZERO_FRACTION);
    }
}

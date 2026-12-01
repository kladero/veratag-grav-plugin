<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

use JsonException;
use stdClass;

final class JsonDecoder
{
    public function decode(string $json): JsonObject|JsonList|string|int|float|bool|null
    {
        try {
            $native = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new DecodeError('Invalid JSON.', 0, $error);
        }
        return $this->fromNative($native);
    }

    // Native JSON decoding returns untyped scalars, arrays and objects at this boundary.
    private function fromNative(mixed $value): JsonObject|JsonList|string|int|float|bool|null
    {
        if ($value === null || is_bool($value) || is_string($value) || is_int($value)) {
            return $value;
        }
        if (is_float($value) && is_finite($value)) {
            return $value;
        }
        if (is_array($value) && array_is_list($value)) {
            $values = [];
            foreach ($value as $item) {
                $values[] = $this->fromNative($item);
            }
            return new JsonList($values);
        }
        if ($value instanceof stdClass) {
            $members = [];
            // Numeric member names arrive as integer keys.
            foreach (get_object_vars($value) as $name => $item) {
                $members[] = new JsonMember(strval($name), $this->fromNative($item));
            }
            return new JsonObject($members);
        }
        throw new DecodeError('Unsupported JSON value.');
    }
}

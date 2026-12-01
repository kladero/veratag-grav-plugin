<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Serving;

use VeraTag\Grav\Model\JsonObject;
use VeraTag\Grav\Model\JsonList;
use VeraTag\Grav\Model\Placement;

final class ParameterBinder
{
    /** @param array<string,string> $slots */
    public function resolve(Placement $placement, array $slots): JsonObject|JsonList|null
    {
        $params = $placement->rawParams;
        if (!$params instanceof JsonObject && !$params instanceof JsonList) {
            return null;
        }
        foreach ($placement->slotBindings as $path => $slot) {
            if (!isset($slots[$slot]) || trim($slots[$slot]) === '') {
                return null;
            }
            $params = $this->set($params, explode('.', $path), $slots[$slot]);
            if ($params === null) {
                return null;
            }
        }
        return $params;
    }

    /** @param list<string> $path */
    private function set(JsonObject|JsonList $root, array $path, string $value): JsonObject|JsonList|null
    {
        $segment = array_shift($path);
        if ($segment === null || $segment === '') {
            return null;
        }
        if ($root instanceof JsonList) {
            if (!ctype_digit($segment) || !array_key_exists((int) $segment, $root->values)) {
                return null;
            }
            $values = $root->values;
            $child = $values[(int) $segment];
            if ($path !== []) {
                $child = $this->set($child instanceof JsonObject || $child instanceof JsonList
                    ? $child : new JsonObject([]), $path, $value);
                if ($child === null) {
                    return null;
                }
            } else {
                $child = $value;
            }
            $values[(int) $segment] = $child;
            return new JsonList(array_values($values));
        }
        if ($path === []) {
            return $root->with($segment, $value);
        }
        $child = $root->has($segment) ? $root->get($segment) : new JsonObject([]);
        $child = $this->set($child instanceof JsonObject || $child instanceof JsonList
            ? $child : new JsonObject([]), $path, $value);
        return $child === null ? null : $root->with($segment, $child);
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class JsonObject
{
    /** @param list<JsonMember> $members */
    public function __construct(public array $members)
    {
        $names = [];
        foreach ($members as $member) {
            if (in_array($member->name, $names, true)) {
                throw new DecodeError('Duplicate JSON object member.');
            }
            $names[] = $member->name;
        }
    }

    /** @param array<string, JsonObject|JsonList|string|int|float|bool|null> $values */
    public static function of(array $values): self
    {
        $members = [];
        foreach ($values as $name => $value) {
            $members[] = new JsonMember($name, $value);
        }
        return new self($members);
    }

    public function with(string $name, JsonObject|JsonList|string|int|float|bool|null $value): self
    {
        $members = [];
        $found = false;
        foreach ($this->members as $member) {
            if ($member->name === $name) {
                $members[] = new JsonMember($name, $value);
                $found = true;
            } else {
                $members[] = $member;
            }
        }
        if (!$found) {
            $members[] = new JsonMember($name, $value);
        }
        return new self($members);
    }

    public function without(string $name): self
    {
        return new self(array_values(array_filter(
            $this->members,
            static fn (JsonMember $member): bool => $member->name !== $name
        )));
    }

    public function has(string $name): bool
    {
        foreach ($this->members as $member) {
            if ($member->name === $name) {
                return true;
            }
        }
        return false;
    }

    public function get(string $name): JsonObject|JsonList|string|int|float|bool|null
    {
        foreach ($this->members as $member) {
            if ($member->name === $name) {
                return $member->value;
            }
        }
        throw new DecodeError('Missing JSON member: ' . $name);
    }

    public function object(string $name): self
    {
        $value = $this->get($name);
        if (!$value instanceof self) {
            throw new DecodeError('Expected JSON object: ' . $name);
        }
        return $value;
    }

    public function list(string $name): JsonList
    {
        $value = $this->get($name);
        if (!$value instanceof JsonList) {
            throw new DecodeError('Expected JSON array: ' . $name);
        }
        return $value;
    }

    public function string(string $name): string
    {
        $value = $this->get($name);
        if (!is_string($value)) {
            throw new DecodeError('Expected string: ' . $name);
        }
        return $value;
    }

    public function nullableString(string $name): ?string
    {
        $value = $this->get($name);
        if ($value !== null && !is_string($value)) {
            throw new DecodeError('Expected nullable string: ' . $name);
        }
        return $value;
    }

    public function boolean(string $name): bool
    {
        $value = $this->get($name);
        if (!is_bool($value)) {
            throw new DecodeError('Expected boolean: ' . $name);
        }
        return $value;
    }

    public function nullableBoolean(string $name): ?bool
    {
        $value = $this->get($name);
        if ($value !== null && !is_bool($value)) {
            throw new DecodeError('Expected nullable boolean: ' . $name);
        }
        return $value;
    }

    public function nullableInteger(string $name): ?int
    {
        $value = $this->get($name);
        if ($value !== null && !is_int($value)) {
            throw new DecodeError('Expected nullable integer: ' . $name);
        }
        return $value;
    }
}

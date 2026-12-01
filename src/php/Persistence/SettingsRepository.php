<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

use VeraTag\Grav\Model\{JsonDecoder, JsonEncoder, JsonList, JsonObject, PersistenceError};

final readonly class SettingsRepository
{
    public function __construct(private Database $database)
    {
    }

    public function get(string $key): JsonObject|JsonList|string|int|float|bool|null
    {
        $value = $this->database->optionalText('SELECT value_json FROM settings WHERE key=:key', ['key' => $key]);
        return $value === null ? null : (new JsonDecoder())->decode($value);
    }

    public function set(string $key, JsonObject|JsonList|string|int|float|bool|null $value): void
    {
        $this->database->execute('INSERT INTO settings(key,value_json) VALUES(:key,:value) '
            . 'ON CONFLICT(key) DO UPDATE SET value_json=excluded.value_json', [
                'key' => $key, 'value' => (new JsonEncoder())->encode($value),
            ]);
    }

    public function object(string $key): ?JsonObject
    {
        $value = $this->get($key);
        if ($value !== null && !$value instanceof JsonObject) {
            throw new PersistenceError('Invalid stored settings object.');
        }
        return $value;
    }

    public function text(string $key): ?string
    {
        $value = $this->get($key);
        if ($value !== null && !is_string($value)) {
            throw new PersistenceError('Invalid stored settings text.');
        }
        return $value;
    }

    public function flag(string $key): bool
    {
        $value = $this->get($key);
        if ($value !== null && !is_bool($value)) {
            throw new PersistenceError('Invalid stored settings flag.');
        }
        return $value === true;
    }

    public function number(string $key): ?int
    {
        $value = $this->get($key);
        if ($value !== null && !is_int($value)) {
            throw new PersistenceError('Invalid stored settings integer.');
        }
        return $value;
    }
}

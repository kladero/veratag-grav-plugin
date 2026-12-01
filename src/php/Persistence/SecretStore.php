<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

use SodiumException;
use VeraTag\Grav\Model\SecretName;
use VeraTag\Grav\Model\SecretValue;
use VeraTag\Grav\Model\StorageError;

final readonly class SecretStore
{
    public function __construct(private Database $database, private PrivateDirectory $directory)
    {
    }

    public function get(SecretName $name): ?SecretValue
    {
        $encrypted = $this->database->optionalText('SELECT encrypted FROM secret_values WHERE name=:name', [
            'name' => $name->value,
        ]);
        if ($encrypted === null) {
            return null;
        }
        if (strlen($encrypted) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            throw new StorageError('Invalid encrypted credential.');
        }
        $key = $this->key();
        try {
            $plain = sodium_crypto_secretbox_open(
                substr($encrypted, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                substr($encrypted, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                $key
            );
            if ($plain === false) {
                throw new StorageError('Credential authentication failed.');
            }
            return new SecretValue($plain);
        } catch (SodiumException $error) {
            throw new StorageError('Credential decryption failed.', 0, $error);
        } finally {
            sodium_memzero($key);
        }
    }

    // Caller holds the site operation lock throughout credential mutation.
    public function put(SecretName $name, SecretValue $value): void
    {
        $key = $this->key();
        try {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $encrypted = $nonce . sodium_crypto_secretbox($value->value, $nonce, $key);
            $this->database->execute('INSERT INTO secret_values(name,encrypted) VALUES(:name,CAST(:encrypted AS BLOB)) '
                . 'ON CONFLICT(name) DO UPDATE SET encrypted=excluded.encrypted', [
                'name' => $name->value,
                'encrypted' => $encrypted,
            ]);
        } catch (SodiumException $error) {
            throw new StorageError('Credential encryption failed.', 0, $error);
        } finally {
            sodium_memzero($key);
        }
    }

    public function delete(SecretName $name): void
    {
        $this->database->execute('DELETE FROM secret_values WHERE name=:name', ['name' => $name->value]);
    }

    private function key(): string
    {
        $file = $this->directory->file('secret.key');
        if (!file_exists($file)) {
            if ($this->database->integer('SELECT count(*) FROM secret_values') !== 0) {
                throw new StorageError('Encryption key is missing while encrypted credentials exist.');
            }
            $this->directory->write('secret.key', random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        }
        $permissions = fileperms($file);
        if ($permissions === false || ($permissions & 0777) !== 0600) {
            throw new StorageError('Encryption key must have mode 0600.');
        }
        $key = file_get_contents($file);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new StorageError('Encryption key has invalid length.');
        }
        return $key;
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

use VeraTag\Grav\Model\StorageError;

final readonly class PrivateDirectory
{
    public string $path;

    public function __construct(string $path)
    {
        if ($path === '' || is_link($path)) {
            throw new StorageError('Invalid private storage directory.');
        }
        if (!is_dir($path) && !mkdir($path, 0700, true)) {
            throw new StorageError('Cannot create private storage directory.');
        }
        if (!chmod($path, 0700) || !is_readable($path) || !is_writable($path)) {
            throw new StorageError('Cannot secure private storage directory.');
        }
        $canonical = realpath($path);
        if ($canonical === false) {
            throw new StorageError('Cannot resolve private storage directory.');
        }
        $this->path = $canonical;
    }

    public function file(string $name): string
    {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/D', $name) !== 1 || str_contains($name, '..')) {
            throw new StorageError('Unsafe private filename.');
        }
        $file = $this->path . DIRECTORY_SEPARATOR . $name;
        if (is_link($file) || (file_exists($file) && !is_file($file))) {
            throw new StorageError('Unexpected private file type.');
        }
        return $file;
    }

    public function write(string $name, string $bytes): void
    {
        $destination = $this->file($name);
        $temporary = $this->file('temp-' . bin2hex(random_bytes(16)));
        $handle = fopen($temporary, 'xb');
        if ($handle === false) {
            throw new StorageError('Cannot create temporary private file.');
        }
        try {
            try {
                if (
                    !chmod($temporary, 0600) || fwrite($handle, $bytes) !== strlen($bytes)
                    || !fflush($handle) || !fsync($handle)
                ) {
                    throw new StorageError('Cannot write private file.');
                }
            } finally {
                fclose($handle);
            }
            if (!rename($temporary, $destination)) {
                throw new StorageError('Cannot replace private file.');
            }
        } finally {
            if (file_exists($temporary) && !unlink($temporary)) {
                throw new StorageError('Cannot remove temporary private file.');
            }
        }
    }
}

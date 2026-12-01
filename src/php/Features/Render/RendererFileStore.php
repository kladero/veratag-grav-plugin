<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Render;

use VeraTag\Grav\Model\RendererBytes;
use VeraTag\Grav\Model\RendererRequirement;
use VeraTag\Grav\Model\Sha256;
use VeraTag\Grav\Model\StorageError;
use VeraTag\Grav\Persistence\PrivateDirectory;

final readonly class RendererFileStore
{
    private PrivateDirectory $directory;

    public function __construct(PrivateDirectory $directory)
    {
        $this->directory = new PrivateDirectory($directory->path . DIRECTORY_SEPARATOR . 'render-scripts');
    }

    public function write(RendererRequirement $required, RendererBytes $bytes): Sha256
    {
        $this->directory->write($this->name($required), $bytes->value);
        return $bytes->sha256();
    }

    public function readVerified(RendererRequirement $required, Sha256 $hash): ?RendererBytes
    {
        $file = $this->directory->file($this->name($required));
        if (!file_exists($file)) {
            return null;
        }
        $bytes = file_get_contents($file, false, null, 0, 1048577);
        if ($bytes === false) {
            throw new StorageError('Cannot read private renderer.');
        }
        if (!hash_equals($hash->value, hash('sha256', $bytes))) {
            return null;
        }
        return new RendererBytes($bytes);
    }

    public function delete(RendererRequirement $required): void
    {
        $file = $this->directory->file($this->name($required));
        if (file_exists($file) && !unlink($file)) {
            throw new StorageError('Cannot remove private renderer.');
        }
    }

    public function clear(): void
    {
        $files = scandir($this->directory->path);
        if ($files === false) {
            throw new StorageError('Cannot enumerate private renderer files.');
        }
        foreach ($files as $name) {
            if (preg_match('/^[a-f0-9]{64}-[A-Za-z0-9][A-Za-z0-9._-]*\\.js$/D', $name) === 1) {
                if (!unlink($this->directory->file($name))) {
                    throw new StorageError('Cannot remove private renderer.');
                }
            }
        }
    }

    private function name(RendererRequirement $required): string
    {
        return hash('sha256', $required->version) . '-' . $required->fileName;
    }
}

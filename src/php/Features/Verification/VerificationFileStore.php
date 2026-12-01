<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Verification;

use VeraTag\Grav\Host\RequestError;
use VeraTag\Grav\Model\{DecodeError, StorageError};
use VeraTag\Grav\Persistence\PrivateDirectory;

final readonly class VerificationFileStore
{
    private PrivateDirectory $directory;

    public function __construct(PrivateDirectory $siteDirectory)
    {
        $this->directory = new PrivateDirectory($siteDirectory->path . DIRECTORY_SEPARATOR . 'verification');
    }

    public function token(): ?string
    {
        $entries = scandir($this->directory->path);
        if ($entries === false) {
            throw new StorageError('Cannot read the private verification directory.');
        }
        $token = null;
        foreach ($entries as $entry) {
            if (preg_match('/^veratag-verify-([A-Za-z0-9_-]+)\.txt$/D', $entry, $match) !== 1) {
                continue;
            }
            if ($token !== null) {
                throw new StorageError('Multiple configured verification files exist.');
            }
            $bytes = file_get_contents($this->directory->file($entry));
            if ($bytes !== $match[1]) {
                throw new StorageError('Invalid private verification file content.');
            }
            $token = $match[1];
        }
        return $token;
    }

    public function configure(string $token): void
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/D', $token) !== 1) {
            throw new DecodeError('verificationFileToken may only contain letters, numbers, underscores, and dashes.');
        }
        $current = $this->token();
        if ($current !== null && $current !== $token) {
            throw new RequestError('An existing verification file must be removed before configuring a new one.', 409);
        }
        if ($current === null) {
            $this->directory->write($this->name($token), $token);
        }
    }

    public function remove(): void
    {
        $token = $this->token();
        if ($token !== null && !unlink($this->directory->file($this->name($token)))) {
            throw new StorageError('Cannot remove the private verification file.');
        }
    }

    private function name(string $token): string
    {
        return 'veratag-verify-' . $token . '.txt';
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

use Closure;
use VeraTag\Grav\Model\StorageError;

final readonly class OperationLock
{
    public function __construct(private PrivateDirectory $directory)
    {
    }

    /** @param Closure(): void $operation */
    public function run(Closure $operation): void
    {
        $file = $this->directory->file('operation.lock');
        $handle = fopen($file, 'c+b');
        if ($handle === false) {
            throw new StorageError('Cannot open private operation lock.');
        }
        try {
            if (!chmod($file, 0600) || !flock($handle, LOCK_EX)) {
                throw new StorageError('Cannot acquire private operation lock.');
            }
            $operation();
        } finally {
            fclose($handle);
        }
    }
}

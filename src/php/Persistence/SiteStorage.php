<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

final readonly class SiteStorage
{
    public Database $database;
    public OperationLock $lock;
    public SecretStore $secrets;
    public PrivateDirectory $directory;

    public function __construct(string $nativeDataPath, string $canonicalSiteUrl, string $environment)
    {
        $scope = hash('sha256', $canonicalSiteUrl . "\0" . $environment);
        $base = new PrivateDirectory($nativeDataPath . DIRECTORY_SEPARATOR . 'veratag');
        $this->directory = new PrivateDirectory($base->path . DIRECTORY_SEPARATOR . $scope);
        $this->lock = new OperationLock($this->directory);
        $databaseFile = $this->directory->file('state.sqlite');
        $this->database = new Database($databaseFile);
        if (!chmod($databaseFile, 0600)) {
            throw new \VeraTag\Grav\Model\StorageError('Cannot secure private database file.');
        }
        $this->lock->run(function (): void {
            (new SchemaMigrator($this->database))->migrate();
        });
        $this->secrets = new SecretStore($this->database, $this->directory);
    }
}

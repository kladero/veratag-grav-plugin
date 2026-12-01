<?php

declare(strict_types=1);

namespace VeraTag\Grav\Host;

use Grav\Common\Grav;
use Grav\Common\Config\Setup;
use VeraTag\Grav\Model\StorageError;

final class NativeRuntimeFactory
{
    public static function create(Grav $grav): Runtime
    {
        $site = GravServices::config($grav)->get('system.custom_base_url');
        $environment = Setup::$environment;
        $data = GravServices::locator($grav)->findResource('user-data://', true, true);
        if (!is_string($site) || $site === '' || !is_string($environment) || $environment === '' || $environment === 'cli' || !is_string($data) || $data === '') {
            throw new StorageError('Set system.custom_base_url and configure a private data stream for this Grav environment; use the site environment explicitly for CLI scheduling.');
        }
        return new Runtime(rtrim($site, '/'), $data, $environment, dirname(__DIR__, 3));
    }
}

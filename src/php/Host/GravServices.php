<?php

declare(strict_types=1);

namespace VeraTag\Grav\Host;

use Grav\Common\Config\Config;
use Grav\Common\Grav;
use Grav\Common\Language\Language;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use RocketTheme\Toolbox\ResourceLocator\UniformResourceLocator;
use VeraTag\Grav\Model\StorageError;

/** Typed access to the services of Grav's untyped container. */
final class GravServices
{
    public static function request(Grav $grav): ServerRequestInterface
    {
        $service = $grav['request'];
        return $service instanceof ServerRequestInterface ? $service : throw self::unavailable('request');
    }

    public static function config(Grav $grav): Config
    {
        $service = $grav['config'];
        return $service instanceof Config ? $service : throw self::unavailable('config');
    }

    public static function locator(Grav $grav): UniformResourceLocator
    {
        $service = $grav['locator'];
        return $service instanceof UniformResourceLocator ? $service : throw self::unavailable('locator');
    }

    public static function language(Grav $grav): Language
    {
        $service = $grav['language'];
        return $service instanceof Language ? $service : throw self::unavailable('language');
    }

    public static function log(Grav $grav): LoggerInterface
    {
        $service = $grav['log'];
        return $service instanceof LoggerInterface ? $service : throw self::unavailable('log');
    }

    private static function unavailable(string $name): StorageError
    {
        return new StorageError('Native Grav service is unavailable: ' . $name . '.');
    }
}

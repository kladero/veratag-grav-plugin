<?php

declare(strict_types=1);

namespace VeraTag\Grav\Bootstrap;

// Native ZIP installation uses the same PSR-4 mapping as the package manifest.
spl_autoload_register(static function (string $class): void {
    $prefix = 'VeraTag\\Grav\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/D', $relative) !== 1) {
        return;
    }
    $path = dirname(__DIR__) . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

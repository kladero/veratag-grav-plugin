<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class ChannelPaths
{
    public function __construct(
        public string $channelDashboardPath,
        public string $channelDisclosureConfigurationsPath,
        public string $channelDisclosureTextTemplatesPath,
        public string $channelDisclosurePlacementsPath,
        public string $channelContentManagementPath,
        public string $channelSettingsPath,
    ) {
        $paths = [$channelDashboardPath, $channelDisclosureConfigurationsPath, $channelDisclosureTextTemplatesPath,
            $channelDisclosurePlacementsPath, $channelContentManagementPath, $channelSettingsPath];
        foreach ($paths as $path) {
            if (
                $path !== '' && (!str_starts_with($path, '/') || str_starts_with($path, '//')
                || preg_match('/[\x00-\x20\x7f\\\\]/', $path) === 1 || str_contains(rawurldecode($path), '..'))
            ) {
                throw new DecodeError('Unsafe channel path.');
            }
        }
    }

    public static function fromJson(JsonObject $value): self
    {
        return new self(
            $value->string('channelDashboardPath'),
            $value->string('channelDisclosureConfigurationsPath'),
            $value->string('channelDisclosureTextTemplatesPath'),
            $value->string('channelDisclosurePlacementsPath'),
            $value->string('channelContentManagementPath'),
            $value->string('channelSettingsPath')
        );
    }
}

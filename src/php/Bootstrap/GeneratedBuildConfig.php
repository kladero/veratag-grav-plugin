<?php

declare(strict_types=1);

namespace VeraTag\Grav\Bootstrap;

final class GeneratedBuildConfig
{
    public const string VERSION = '1.0.0';
    public const string BACKEND_BASE_URL = 'https://vera-tag.kladero.com/api';
    public const string DASHBOARD_BASE_URL = 'https://vera-tag.kladero.com/app/';
    public const string BACKEND_HOST = 'vera-tag.kladero.com';
    public const string CHANNEL_TYPE = 'channel:type:cms:grav';
    public const bool ERROR_LOGGING_ENABLED = false;
    public const array BACKEND_PATHS = [
        '/api/cms-integrations/pull-synchronization',
        '/api/cms-integrations/render-script',
        '/api/cms-integrations/push-api',
        '/api/cms-integrations/push-api/enabled',
        '/api/cms-integrations/visitor-disclosure-language-settings',
    ];
}

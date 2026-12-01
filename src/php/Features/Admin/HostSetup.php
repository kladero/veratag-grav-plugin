<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Admin;

use VeraTag\Grav\Model\{JsonList,JsonObject};
use VeraTag\Grav\Persistence\SettingsRepository;

/** Lists only checks whose state can change while the plugin is running. */
final readonly class HostSetup
{
    public function __construct(private SettingsRepository $settings)
    {
    }
    public function status(): JsonObject
    {
        $heartbeat = $this->settings->number('scheduler_heartbeat');
        $scheduler = $heartbeat === null ? 'warning' : (time() - $heartbeat <= 120 ? 'ok' : 'action_required');
        $detail = 'The Grav scheduler must run every minute. Run bin/grav scheduler --env=<host> -i from the site root as the site user, using the site environment, and install the displayed cron entry.';
        if ($heartbeat !== null) {
            $detail .= ' Last heartbeat: ' . gmdate('c', $heartbeat) . '.';
        }
        $header = $this->settings->flag('push_header_observed');
        $verification = $this->settings->flag('verification_observed');
        return JsonObject::of(['title' => 'Extension setup','actionLabel' => 'Check setup again','actionRequired' => $scheduler === 'action_required','checks' => new JsonList([
            $this->check('scheduler', 'Grav scheduler', $scheduler, $detail),
            $this->check('push-authorization', 'Push authorization header', $header ? 'ok' : 'warning', 'Forward the Authorization header to PHP on /veratag/v1/push-api/receive. Push synchronization requires it. ' . ($header ? 'A valid header was observed.' : 'No valid header has been observed yet.')),
            $this->check('verification-route', 'Domain verification URL', $verification ? 'ok' : 'warning', 'Allow requests to /.well-known/veratag-verify-*.txt to reach Grav. ' . ($verification ? 'A valid request was observed.' : 'Open the configured verification URL to confirm.')),
        ])]);
    }
    private function check(string $id, string $label, string $state, string $detail): JsonObject
    {
        return JsonObject::of(['id' => $id,'label' => $label,'state' => $state,'detail' => $detail]);
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Reset;

use VeraTag\Grav\Backend\BackendFailure;
use VeraTag\Grav\Features\Pull\PullService;
use VeraTag\Grav\Features\Push\PushConfigurationService;
use VeraTag\Grav\Features\Render\RendererService;
use VeraTag\Grav\Features\Verification\VerificationService;
use VeraTag\Grav\Model\{JsonObject, SecretName};
use VeraTag\Grav\Persistence\SettingsRepository;
use VeraTag\Grav\Persistence\SiteStorage;

final readonly class ResetService
{
    public function __construct(
        private SiteStorage $storage,
        private PushConfigurationService $push,
        private RendererService $renderers,
        private VerificationService $verification
    ) {
    }

    public function disconnect(): JsonObject
    {
        $warning = null;
        if ($this->storage->secrets->get(SecretName::ApiKey) !== null) {
            try {
                $this->push->remove();
            } catch (BackendFailure $error) {
                $warning = $error->getMessage();
            }
        }
        $this->channelDeleted();
        return JsonObject::of(['ok' => true,'backendRemovalWarning' => $warning]);
    }

    public function channelDeleted(): void
    {
        $this->verification->remove();
        $this->storage->database->transaction(function (): void {
            foreach (
                ['batches','configurations','placements','text_templates','render_scripts',
                'render_script_fetch_statuses','push_received_log','secret_values','settings'] as $table
            ) {
                $this->storage->database->execute('DELETE FROM ' . $table);
            }
            $settings = new SettingsRepository($this->storage->database);
            $now = time();
            $settings->set('pull_due', $now);
            $settings->set('render_due', $now + PullService::INTERVAL);
        });
        $this->renderers->files->clear();
    }
}

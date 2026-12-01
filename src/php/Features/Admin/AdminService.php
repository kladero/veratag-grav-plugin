<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Admin;

use VeraTag\Grav\Backend\{BackendClient,BackendFailure,Endpoint,StatusSource};
use VeraTag\Grav\Bootstrap\GeneratedBuildConfig;
use VeraTag\Grav\Features\{Pull\PullService,Push\PushConfigurationService,Render\RendererService,Reset\ResetService,Verification\VerificationService};
use VeraTag\Grav\Host\{RequestError,PublicResponse};
use VeraTag\Grav\Model\{DecodeError,JsonObject,LanguageMode,LanguageTag,SecretName,SecretValue};
use VeraTag\Grav\Persistence\{SiteStorage,SettingsRepository,SnapshotRepository};

final readonly class AdminService
{
    public function __construct(private SiteStorage $storage, private SettingsRepository $settings, private SnapshotRepository $snapshots, private BackendClient $backend, private PullService $pull, private PushConfigurationService $push, private RendererService $render, private ResetService $reset, private VerificationService $verification)
    {
    }
    public function dispatch(string $method, string $path, JsonObject $body, AdminQuery $query): PublicResponse
    {
        $response = null;
        $this->storage->lock->run(function () use ($method, $path, $body, $query, &$response): void {
            $this->pull->initializeSchedule();
            $value = match ($method . ' ' . $path) {
                'GET settings'=>$this->settingsResponse(),
                'POST settings'=>$this->update($body),
                'GET visitor-disclosure-language-settings'=>$this->language(),
                'PUT visitor-disclosure-language-settings'=>$this->updateLanguage($body),
                'POST host-setup'=>(new HostSetup($this->settings))->status(),
                'GET verification-file'=>JsonObject::of(['verificationFile' => $this->verification->state()]),
                'POST verification-file'=>JsonObject::of(['verificationFile' => $this->verification->configure($body->string('verificationFileToken'))]),
                'DELETE verification-file'=>JsonObject::of(['verificationFile' => $this->verification->remove()]),
                'GET pull-synchronization/status'=>$this->due(),
                'POST pull-synchronization/run'=>$this->runPull(),
                'GET raw-disclosures'=>$this->snapshots->raw(),
                'GET content-overview'=>(new AdminLists($this->storage->database))->content($query),
                'GET content-overview/page-urls'=>(new AdminLists($this->storage->database))->pageUrls(),
                'GET render-script-sync/status'=>$this->render->status(),
                'POST render-script-sync/pull'=>$this->runRender(),
                'GET push-api'=>$this->push->status(),
                'PUT push-api'=>$this->push->configure(),
                'PATCH push-api/enabled'=>$this->push->setEnabled($body->boolean('enabled')),
                'DELETE push-api'=>$this->push->remove(),
                'GET push-api/recent'=>(new AdminLists($this->storage->database))->receipts($query),
                'POST unregister-from-channel'=>$this->reset->disconnect(),
                default=>throw new RequestError('Admin action not found.', 404),
            };
            $status = $path === 'pull-synchronization/run' && !$value->boolean('ok') ? 500 : 200;
            $response = PublicResponse::json($status, $value);
        });
        if (!$response instanceof PublicResponse) {
            throw new \LogicException('Admin action returned no response.');
        }
        return $response;
    }
    private function language(): JsonObject
    {
        $channel = $this->settings->object('channel');
        $mode = $channel !== null && $channel->has('visitorPreferredDisclosureLanguageMode') ? $channel->string('visitorPreferredDisclosureLanguageMode') : '';
        $fallback = $channel !== null && $channel->has('visitorFallbackDisclosureLanguageBcp47') ? $channel->string('visitorFallbackDisclosureLanguageBcp47') : '';
        return JsonObject::of(['preferredMode' => $mode,'fallbackLanguageBcp47' => $fallback,'hasBeenSynced' => $mode !== '' && $fallback !== '']);
    }
    private function updateLanguage(JsonObject $body): JsonObject
    {
        if (!$this->language()->boolean('hasBeenSynced')) {
            throw new RequestError('Disclosure language settings have not been synchronized.', 409);
        }
        $mode = $body->string('preferredMode');
        $fallback = $body->string('fallbackLanguageBcp47');
        if (LanguageMode::tryFrom($mode) === null) {
            throw new DecodeError('Invalid preferred mode.');
        } LanguageTag::fallback($fallback);
        $result = $this->backend->request(Endpoint::Language, 'PUT', $this->storage->secrets->get(SecretName::ApiKey), JsonObject::of(['preferredMode' => $mode,'fallbackLanguageBcp47' => $fallback]));
        $confirmed = $this->backend->json($result);
        try {
            $mode = $confirmed->string('preferredMode');
            $fallback = $confirmed->string('fallbackLanguageBcp47');
            if (LanguageMode::tryFrom($mode) === null) {
                throw new DecodeError('Invalid confirmed preferred mode.');
            }
            LanguageTag::fallback($fallback);
        } catch (DecodeError $error) {
            throw new BackendFailure($error->getMessage(), StatusSource::Backend, $result->code, $result->statusText);
        }
        $channel = $this->settings->object('channel');
        if ($channel === null) {
            throw new \LogicException('Missing channel.');
        }
        $this->settings->set('channel', $channel->with('visitorPreferredDisclosureLanguageMode', $mode)->with('visitorFallbackDisclosureLanguageBcp47', $fallback));
        return $this->language();
    }
    private function settingsResponse(): JsonObject
    {
        $key = $this->storage->secrets->get(SecretName::ApiKey);
        $compatibility = $this->backend->compatibility($key);
        $channel = $this->settings->object('channel');
        $path = $channel?->object('paths')->string('channelDashboardPath') ?? '';
        $response = JsonObject::of(['apiKey' => $key->value ?? '','channelDashboardUrl' => $path === '' ? '' : rtrim(GeneratedBuildConfig::DASHBOARD_BASE_URL, '/') . $path,'channelDisplayName' => $channel?->string('displayName') ?? '','channelVisitorDisclosureLanguageSettings' => $this->language(),'compatibility' => $compatibility,'hasConnectedSuccessfullyAtLeastOnce' => $this->settings->flag('connected'),'hostSetup' => (new HostSetup($this->settings))->status(),'lastPullSynchronizationStatus' => $this->settings->object('pull_status') ?? PullService::initialStatus(),'veratagDashboardBaseUrl' => GeneratedBuildConfig::DASHBOARD_BASE_URL]);
        return $response;
    }
    private function update(JsonObject $body): JsonObject
    {
        $key = $body->has('apiKey') ? trim($body->string('apiKey')) : null;
        $credential = $key === null || $key === '' ? null : new SecretValue($key);
        $keyChanged = $key !== null && $key !== ($this->storage->secrets->get(SecretName::ApiKey)->value ?? '');
        $runPull = $keyChanged;
        if ($runPull) {
            $this->storage->database->transaction(function () use (
                $credential,
                $keyChanged,
            ): void {
                if ($keyChanged) {
                    if ($credential === null) {
                        $this->storage->secrets->delete(SecretName::ApiKey);
                    } else {
                        $this->storage->secrets->put(SecretName::ApiKey, $credential);
                    }
                }
                $this->settings->set('pull_status', PullService::initialStatus());
            });
            $this->pull->run();
        }
        return $this->settingsResponse();
    }
    private function due(): JsonObject
    {
        $this->pull->runPullDue();
        return $this->pull->status()->with('ok', true)->with('message', 'Pull synchronization status loaded successfully.')->with('batchId', null);
    }
    private function runPull(): JsonObject
    {
        $attempt = $this->pull->run();
        $batch = $this->storage->database->integer('SELECT coalesce(max(id),0) FROM batches');
        return $this->pull->status()->with('batchId', $attempt->boolean('ok') && $batch !== 0 ? $batch : null)->with('ok', $attempt->boolean('ok'))->with('message', $attempt->string('message'));
    }
    private function runRender(): JsonObject
    {
        $this->render->reconcileAll();
        return $this->render->status();
    }
}

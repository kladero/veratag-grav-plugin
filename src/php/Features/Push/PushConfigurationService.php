<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Push;

use VeraTag\Grav\Backend\{BackendClient, BackendFailure, Endpoint, StatusSource};
use VeraTag\Grav\Model\{DecodeError, JsonObject, PushAttemptStatus, SecretName, SecretValue};
use VeraTag\Grav\Persistence\{SettingsRepository, SiteStorage};

final readonly class PushConfigurationService
{
    public function __construct(
        private SiteStorage $storage,
        private SettingsRepository $settings,
        private BackendClient $backend,
        private string $site
    ) {
    }

    public function receivingUrl(): string
    {
        return rtrim($this->site, '/') . '/veratag/v1/push-api/receive';
    }

    public function status(): JsonObject
    {
        $key = $this->storage->secrets->get(SecretName::ApiKey);
        if ($key === null) {
            return $this->emptyStatus();
        }
        return $this->normalize($this->backend->json($this->backend->request(Endpoint::Push, 'GET', $key)));
    }

    public function configure(): JsonObject
    {
        $secret = new SecretValue(rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='));
        $status = $this->normalize($this->backend->json($this->backend->request(
            Endpoint::Push,
            'PUT',
            $this->storage->secrets->get(SecretName::ApiKey),
            JsonObject::of(['endpointUrl' => $this->receivingUrl(),'secret' => $secret->value])
        )));
        $this->storage->database->transaction(function () use ($secret, $status): void {
            $this->storage->secrets->put(SecretName::PushSecret, $secret);
            $this->settings->set('push_enabled', $status->boolean('enabled'));
        });
        return $status;
    }

    public function setEnabled(bool $enabled): JsonObject
    {
        $status = $this->normalize($this->backend->json($this->backend->request(
            Endpoint::PushEnabled,
            'PATCH',
            $this->storage->secrets->get(SecretName::ApiKey),
            JsonObject::of(['enabled' => $enabled])
        )));
        $this->settings->set('push_enabled', $status->boolean('enabled'));
        return $status;
    }

    public function remove(): JsonObject
    {
        $key = $this->storage->secrets->get(SecretName::ApiKey);
        $result = $this->backend->request(Endpoint::Push, 'DELETE', $key);
        $status = $result->ok() && trim($result->body) === '' ? $this->emptyStatus()
            : $this->normalize($this->backend->json($result));
        $this->storage->database->transaction(function (): void {
            $this->storage->secrets->delete(SecretName::PushSecret);
            $this->settings->set('push_enabled', false);
        });
        return $status;
    }

    private function normalize(JsonObject $response): JsonObject
    {
        try {
            $status = $response->nullableString('lastPushAttemptStatus');
            if ($status !== null && PushAttemptStatus::tryFrom($status) === null) {
                throw new DecodeError('Invalid backend push attempt status.');
            }
            return JsonObject::of(['configured' => $response->boolean('configured'),'enabled' => $response->boolean('enabled'),
                'endpointUrl' => $response->nullableString('endpointUrl'),'hasCredential' => $response->boolean('hasCredential'),
                'secretStub' => $response->nullableString('secretStub'),'lastPushAttemptAt' => $response->nullableString('lastPushAttemptAt'),
                'lastPushAttemptStatus' => $status,'lastPushAttemptStatusMessage' => $response->nullableString('lastPushAttemptStatusMessage'),
                'lastSuccessfulPushAt' => $response->nullableString('lastSuccessfulPushAt'),
                'lastSuccessfulPushMessage' => $response->nullableString('lastSuccessfulPushMessage'),'receivingUrl' => $this->receivingUrl()]);
        } catch (DecodeError $error) {
            throw new BackendFailure($error->getMessage(), StatusSource::Backend);
        }
    }

    private function emptyStatus(): JsonObject
    {
        return JsonObject::of(['configured' => false,'enabled' => false,'endpointUrl' => null,'hasCredential' => false,
            'secretStub' => null,'lastPushAttemptAt' => null,'lastPushAttemptStatus' => null,'lastPushAttemptStatusMessage' => null,
            'lastSuccessfulPushAt' => null,'lastSuccessfulPushMessage' => null,'receivingUrl' => $this->receivingUrl()]);
    }
}

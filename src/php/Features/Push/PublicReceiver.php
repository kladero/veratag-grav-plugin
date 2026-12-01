<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Push;

use Throwable;
use VeraTag\Grav\Host\PublicResponse;
use VeraTag\Grav\Model\{DecodeError, JsonDecoder, JsonObject, PersistenceError, SecretName, StorageError};
use VeraTag\Grav\Persistence\{SettingsRepository, SiteStorage};

final readonly class PublicReceiver
{
    public function __construct(private SiteStorage $storage, private SettingsRepository $settings, private PushService $push)
    {
    }

    public function receive(string $authorization, string $body): PublicResponse
    {
        $response = null;
        $this->storage->lock->run(function () use ($authorization, $body, &$response): void {
            $response = $this->receiveLocked($authorization, $body);
        });
        if (!$response instanceof PublicResponse) {
            throw new \LogicException('Public receiver did not return a response.');
        }
        return $response;
    }

    private function receiveLocked(string $authorization, string $body): PublicResponse
    {
        if (!$this->settings->flag('push_enabled')) {
            return $this->error(403, 'Push API receiving is disabled.');
        }
        $secret = $this->storage->secrets->get(SecretName::PushSecret);
        if (
            $secret === null || preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $match) !== 1
            || !hash_equals($secret->value, trim($match[1]))
        ) {
            return $this->error(401, 'Invalid push API credential.');
        }
        $this->settings->set('push_header_observed', true);
        try {
            $decoded = (new JsonDecoder())->decode($body);
            if (!$decoded instanceof JsonObject) {
                throw new DecodeError('Push payload must contain string instruction and object data.');
            }
            $envelope = PushEnvelope::fromJson($decoded);
        } catch (DecodeError $error) {
            return $this->error(400, $error->getMessage());
        }
        try {
            $this->push->apply($envelope);
        } catch (DecodeError $error) {
            return $this->failed($envelope, 400, $error->getMessage());
        } catch (PersistenceError | StorageError) {
            return $this->failed($envelope, 500, 'Unable to apply push instruction to private storage.');
        } catch (Throwable) {
            return $this->failed($envelope, 500, 'Unexpected failure while applying push instruction.');
        }
        $this->push->receipt($envelope, true, null);
        return PublicResponse::json(200, JsonObject::of(['ok' => true,'instruction' => $envelope->instruction,'ref' => $envelope->ref]));
    }

    private function error(int $status, string $message): PublicResponse
    {
        return PublicResponse::json($status, JsonObject::of(['message' => $message]));
    }

    private function failed(PushEnvelope $envelope, int $status, string $message): PublicResponse
    {
        $this->push->receipt($envelope, false, $message);
        return PublicResponse::json($status, JsonObject::of(['ok' => false,'instruction' => $envelope->instruction,
            'ref' => $envelope->ref,'message' => $message]));
    }
}

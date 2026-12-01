<?php

declare(strict_types=1);

namespace VeraTag\Grav\Backend;

use VeraTag\Grav\Model\{DecodeError, JsonDecoder, JsonObject, RendererBytes, SecretValue};
use VeraTag\Grav\Persistence\SettingsRepository;

final readonly class BackendClient
{
    public function __construct(private SettingsRepository $settings, private string $site, private string $root)
    {
    }

    public function request(
        Endpoint $endpoint,
        string $method,
        ?SecretValue $key,
        ?JsonObject $body = null,
        ?string $version = null
    ): HttpResult {
        if ($key === null && $endpoint !== Endpoint::Pull && $endpoint !== Endpoint::Renderer) {
            throw new BackendFailure('Missing Pull Synchronization API Key.', StatusSource::Local);
        }
        if ($key === null) {
            throw new BackendFailure('Missing Pull Synchronization API Key.', StatusSource::Local);
        }
        return (new HttpClient())->request($endpoint, $method, $key, $body, $version);
    }

    public function json(HttpResult $result): JsonObject
    {
        if (!$result->ok()) {
            throw (new BackendErrorDescriber())->describe($result);
        }
        try {
            $value = (new JsonDecoder())->decode($result->body);
            if (!$value instanceof JsonObject) {
                throw new DecodeError('Backend response must be an object.');
            }
            return $value;
        } catch (DecodeError) {
            throw new BackendFailure(
                'Backend response body is not valid JSON.',
                StatusSource::Backend,
                $result->code,
                $result->statusText
            );
        }
    }

    public function compatibility(?SecretValue $key): JsonObject
    {
        $ok = JsonObject::of(['status' => 'ok','message' => null]);
        if ($key === null) {
            return $ok;
        }
        try {
            $result = $this->request(Endpoint::Push, 'GET', $key);
        } catch (BackendFailure) {
            // Compatibility is only determined by an explicit backend release status.
            return $ok;
        }
        return (new BackendErrorDescriber())->compatibility($result);
    }

    public function renderer(?SecretValue $key, string $version): RendererDownload
    {
        $result = $this->request(Endpoint::Renderer, 'GET', $key, null, $version);
        if (!$result->ok()) {
            throw (new BackendErrorDescriber())->describe($result);
        }
        try {
            return new RendererDownload(new RendererBytes($result->body), $result->code, $result->statusText);
        } catch (DecodeError $error) {
            throw new BackendFailure($error->getMessage(), StatusSource::Backend, $result->code, $result->statusText);
        }
    }
}

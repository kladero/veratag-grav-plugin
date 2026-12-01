<?php

declare(strict_types=1);

namespace VeraTag\Grav\Backend;

use VeraTag\Grav\Model\{DecodeError, JsonDecoder, JsonObject};

final class BackendErrorDescriber
{
    public function describe(HttpResult $result): BackendFailure
    {
        [$status, $message] = $this->details($result);
        return new BackendFailure($message ?? 'Backend request failed (' . $result->code . ' ' . $result->statusText . ').', StatusSource::Http, $result->code, $result->statusText, $status);
    }

    public function compatibility(HttpResult $result): JsonObject
    {
        [$status, $message] = $this->details($result);
        return match ($status) {
            'CMS_PLUGIN_UPDATE_REQUIRED' => JsonObject::of(['status' => 'update_required','message' => $message ?? 'This plugin version is no longer supported. Please update.']),
            'CMS_PLUGIN_DISABLED' => JsonObject::of(['status' => 'disabled','message' => $message ?? 'This integration is currently disabled on the vera[tag] platform.']),
            default => JsonObject::of(['status' => 'ok','message' => null]),
        };
    }

    /** @return array{?string, ?string} */
    private function details(HttpResult $result): array
    {
        $message = null;
        $status = null;
        try {
            $decoded = (new JsonDecoder())->decode($result->body);
            if ($decoded instanceof JsonObject) {
                if ($decoded->has('message') && is_string($candidate = $decoded->get('message')) && trim($candidate) !== '') {
                    $message = trim($candidate);
                }
                if ($decoded->has('status') && is_string($candidate = $decoded->get('status'))) {
                    $status = trim($candidate);
                }
            }
        } catch (DecodeError) {
            // HTTP errors may have non-JSON bodies; report the observed HTTP status without echoing private payloads.
            return [null, null];
        }
        return [$status, $message];
    }
}

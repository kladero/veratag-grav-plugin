<?php

declare(strict_types=1);

namespace VeraTag\Grav\Backend;

use VeraTag\Grav\Bootstrap\GeneratedBuildConfig;
use VeraTag\Grav\Model\{JsonEncoder, JsonObject, SecretValue};

final class HttpClient
{
    public function request(
        Endpoint $endpoint,
        string $method,
        SecretValue $key,
        ?JsonObject $body = null,
        ?string $version = null
    ): HttpResult {
        if ($method === '') {
            throw new BackendFailure('Request method is required.', StatusSource::Local);
        }
        $url = GeneratedBuildConfig::BACKEND_BASE_URL . $endpoint->value;
        $parts = parse_url($url);
        if (
            $parts === false || ($parts['scheme'] ?? null) !== 'https'
            || ($parts['host'] ?? null) !== GeneratedBuildConfig::BACKEND_HOST
            || !in_array($parts['path'] ?? '', GeneratedBuildConfig::BACKEND_PATHS, true)
        ) {
            throw new BackendFailure('Invalid backend endpoint.', StatusSource::Local);
        }
        if ($endpoint === Endpoint::Renderer) {
            if ($version === null || trim($version) === '') {
                throw new BackendFailure('Renderer version is required.', StatusSource::Local);
            }
            $url .= '?version=' . rawurlencode($version);
        }
        $limit = $endpoint === Endpoint::Renderer ? 1048576 : 33554432;
        $headers = [$endpoint === Endpoint::Renderer ? 'Accept: application/javascript' : 'Accept: application/json', 'Authorization: Bearer ' . $key->value,
            'X-Cms-Plugin-Channel-Type: ' . GeneratedBuildConfig::CHANNEL_TYPE,
            'X-Cms-Plugin-Version: ' . GeneratedBuildConfig::VERSION];
        $handle = curl_init($url);
        if ($handle === false) {
            throw new BackendFailure('Cannot initialize backend transport.', StatusSource::Local);
        }
        $bytes = '';
        $statusText = '';
        $overflow = false;
        $options = [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS_STR => 'https', CURLOPT_HEADERFUNCTION => static function (\CurlHandle $curl, string $header) use (&$statusText): int {
                if (preg_match('~^HTTP/\S+\s+\d{3}(?:\s+(.*))?~', trim($header), $match) === 1) {
                    $statusText = trim($match[1] ?? '');
                }
                return strlen($header);
            }, CURLOPT_WRITEFUNCTION => static function (\CurlHandle $curl, string $chunk) use (&$bytes, &$overflow, $limit): int {
                if (strlen($bytes) + strlen($chunk) > $limit) {
                    $overflow = true;
                    return 0;
                }
                $bytes .= $chunk;
                return strlen($chunk);
            }];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = (new JsonEncoder())->encode($body);
        }
        $options[CURLOPT_HTTPHEADER] = $headers;
        try {
            if (!curl_setopt_array($handle, $options)) {
                throw new BackendFailure('Cannot configure backend transport.', StatusSource::Local);
            }
            $ok = curl_exec($handle);
            $code = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            if ($ok === false) {
                throw new BackendFailure($overflow ? 'Backend response exceeds the permitted size.' :
                    'Backend transport failed: ' . curl_strerror(curl_errno($handle)), $overflow && $code >= 200 && $code < 300 ? StatusSource::Backend : StatusSource::Http, $code, $statusText);
            }
            return new HttpResult($code, $statusText, $bytes);
        } finally {
            curl_close($handle);
        }
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Verification;

use VeraTag\Grav\Model\JsonObject;
use VeraTag\Grav\Persistence\SettingsRepository;

final readonly class VerificationService
{
    public function __construct(private SettingsRepository $settings, private VerificationFileStore $files, private string $site)
    {
    }

    public function state(): JsonObject
    {
        $token = $this->files->token();
        return JsonObject::of(['exists' => $token !== null,'token' => $token ?? '',
            'url' => $token === null ? '' : $this->url($token)]);
    }

    public function configure(string $token): JsonObject
    {
        $token = trim($token);
        $changed = $this->files->token() !== $token;
        $this->files->configure($token);
        if ($changed) {
            $this->settings->set('verification_observed', false);
        }
        return $this->state();
    }

    public function remove(): JsonObject
    {
        $this->files->remove();
        $this->settings->set('verification_observed', false);
        return $this->state();
    }

    public function serve(string $token): ?string
    {
        $stored = $this->files->token();
        if ($stored !== null && hash_equals($stored, $token)) {
            $this->settings->set('verification_observed', true);
            return $stored;
        }
        return null;
    }

    private function url(string $token): string
    {
        return rtrim($this->site, '/') . '/.well-known/veratag-verify-' . $token . '.txt';
    }
}

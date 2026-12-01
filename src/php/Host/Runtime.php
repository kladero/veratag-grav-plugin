<?php

declare(strict_types=1);

namespace VeraTag\Grav\Host;

use VeraTag\Grav\Backend\BackendClient;
use VeraTag\Grav\Features\{Admin\AdminService,Pull\PullService,Push\PublicReceiver,Push\PushService,Push\PushConfigurationService,Reset\ResetService,Render\RendererService,Verification\VerificationService,Verification\VerificationFileStore,Serving\DisclosureResolver,Serving\HtmlInjector,Serving\PageContext};
use VeraTag\Grav\Model\{DecodeError,JsonObject,RendererRequirement,Sha256,StorageError};
use VeraTag\Grav\Persistence\{SiteStorage,SettingsRepository,SnapshotRepository};

final readonly class Runtime
{
    public SiteStorage $storage;
    public SettingsRepository $settings;
    public SnapshotRepository $snapshots;
    public AdminService $admin;
    private PullService $pull;
    private PublicReceiver $receiver;
    private VerificationService $verification;
    private RendererService $render;
    public string $basePath;

    public function __construct(public string $site, string $dataPath, string $environment, string $root)
    {
        $parts = parse_url($site);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || !in_array($parts['scheme'], ['http','https'], true) || (isset($parts['user']) || isset($parts['pass'])) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new StorageError('Set system.custom_base_url to the canonical HTTP(S) site URL.');
        }
        $this->basePath = rtrim($parts['path'] ?? '', '/');
        if (!extension_loaded('pdo_sqlite') || !extension_loaded('curl') || !extension_loaded('sodium')) {
            throw new StorageError('Enable PHP PDO SQLite, cURL and sodium before using vera[tag].');
        }
        $this->storage = new SiteStorage($dataPath, $site, $environment);
        $this->settings = new SettingsRepository($this->storage->database);
        $this->snapshots = new SnapshotRepository($this->storage->database);
        $backend = new BackendClient($this->settings, $site, $root);
        $this->render = new RendererService($this->storage, $backend);
        $this->pull = new PullService($this->storage, $this->settings, $this->snapshots, $backend, $this->render);
        $pushConfig = new PushConfigurationService($this->storage, $this->settings, $backend, $site);
        $this->verification = new VerificationService($this->settings, new VerificationFileStore($this->storage->directory), $site);
        $reset = new ResetService($this->storage, $pushConfig, $this->render, $this->verification);
        $push = new PushService($this->storage, $this->settings, $this->snapshots, $this->render, $reset);
        $this->receiver = new PublicReceiver($this->storage, $this->settings, $push);
        $this->admin = new AdminService($this->storage, $this->settings, $this->snapshots, $backend, $this->pull, $pushConfig, $this->render, $reset, $this->verification);
    }
    public function tick(): void
    {
        $this->storage->lock->run(function (): void {
            $this->settings->set('scheduler_heartbeat', time());
            $this->pull->runDue();
        });
    }
    public function publicRoute(string $method, string $uri, string $authorization, string $body): ?PublicResponse
    {
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || !str_starts_with($path, $this->basePath . '/')) {
            return null;
        }
        $route = substr($path, strlen($this->basePath));
        if ($route === '/veratag/v1/push-api/receive') {
            return $method === 'POST' ? $this->receiver->receive($authorization, $body) : $this->error(405, 'Method not allowed.');
        }
        if (preg_match('~^/\.well-known/veratag-verify-([A-Za-z0-9_-]+)\.txt$~D', $route, $match) === 1) {
            if ($method !== 'GET' && $method !== 'HEAD') {
                return $this->error(405, 'Method not allowed.');
            }
            $token = null;
            $this->storage->lock->run(function () use ($match, &$token): void {
                $token = $this->verification->serve($match[1]);
            });
            return $token === null ? $this->error(404, 'Verification file not found.') : new PublicResponse(200, 'text/plain; charset=utf-8', $method === 'HEAD' ? '' : $token);
        }
        if (str_starts_with($route, '/veratag/v1/render-scripts/')) {
            if ($method !== 'GET' && $method !== 'HEAD') {
                return $this->error(405, 'Method not allowed.');
            }
            if (preg_match('~^/veratag/v1/render-scripts/([A-Za-z0-9][A-Za-z0-9._-]*\.js)$~D', $route, $match) !== 1) {
                return $this->error(404, 'Renderer not found.');
            }
            $query = parse_url($uri, PHP_URL_QUERY);
            $params = [];
            if (is_string($query)) {
                parse_str($query, $params);
            }
            if (count($params) !== 2 || !is_string($params['v'] ?? null) || !is_string($params['h'] ?? null)) {
                return $this->error(404, 'Renderer not found.');
            }
            try {
                $required = new RendererRequirement($match[1], $params['v']);
                $hash = new Sha256($params['h']);
            } catch (DecodeError) {
                return $this->error(404, 'Renderer not found.');
            }
            $bytes = $this->render->read($required, $hash);
            return $bytes === null ? $this->error(404, 'Renderer not found.') : new PublicResponse(200, 'application/javascript; charset=utf-8', $method === 'HEAD' ? '' : $bytes->value, 'public, max-age=31536000, immutable');
        }
        return null;
    }
    public function inject(string $html, string $uri, string $language, string $acceptLanguage): string
    {
        $result = $html;
        $this->storage->database->transaction(function () use ($html, $uri, $language, $acceptLanguage, &$result): void {
            $snapshot = $this->snapshots->read();
            if ($snapshot === null) {
                return;
            }
            $payload = (new DisclosureResolver())->resolve($snapshot, new PageContext($this->site, $uri, $language, $acceptLanguage), $snapshot->channelDetails->language);
            if ($payload === null) {
                return;
            }$urls = [];
            foreach ($payload->renderers as $requirement) {
                $hash = $this->render->verifiedHash($requirement);
                if ($hash !== null) {
                    $urls[] = $this->basePath . '/veratag/v1/render-scripts/' . rawurlencode($requirement->fileName) . '?v=' . rawurlencode($requirement->version) . '&h=' . $hash->value;
                }
            }
            $result = (new HtmlInjector())->inject($html, $payload, $urls);
        });
        return $result;
    }
    private function error(int $status, string $message): PublicResponse
    {
        return PublicResponse::json($status, JsonObject::of(['message' => $message]));
    }
}

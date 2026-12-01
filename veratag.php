<?php

declare(strict_types=1);

namespace Grav\Plugin;

use Grav\Common\{Grav,Plugin};
use Grav\Common\Page\Interfaces\PageInterface;
use Grav\Common\Scheduler\Scheduler;
use Grav\Plugin\Api\ApiRouteCollector;
use Grav\Framework\Psr7\Response;
use RocketTheme\Toolbox\Event\Event;
use VeraTag\Grav\Host\{GravServices,NativeApiController,NativeRuntimeFactory,PublicResponse};
use VeraTag\Grav\Model\{DecodeError,JsonObject,PersistenceError,StorageError};

require_once __DIR__ . '/src/php/Bootstrap/Autoload.php';

final class VeratagPlugin extends Plugin
{
    /** @return array<string, array{string, int}> */
    public static function getSubscribedEvents(): array
    {
        return ['onPluginsInitialized' => ['onPluginsInitialized',100], 'onSchedulerInitialized' => ['onSchedulerInitialized',0],
            'onOutputGenerated' => ['onOutputGenerated',-100], 'onApiRegisterRoutes' => ['onApiRegisterRoutes',0],
            'onApiSidebarItems' => ['onApiSidebarItems',0], 'onApiPluginPageInfo' => ['onApiPluginPageInfo',0]];
    }
    public function onPluginsInitialized(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $request = GravServices::request($this->grav);
        $path = $request->getUri()->getPath();
        if (!str_contains($path, '/veratag/v1/') && !str_contains($path, '/.well-known/veratag-verify-')) {
            return;
        }
        try {
            $runtime = NativeRuntimeFactory::create($this->grav);
            $response = $runtime->publicRoute($request->getMethod(), $path . ($request->getUri()->getQuery() === '' ? '' : '?' . $request->getUri()->getQuery()), $request->getHeaderLine('Authorization'), (string)$request->getBody());
        } catch (PersistenceError | StorageError | DecodeError) {
            $response = PublicResponse::json(503, JsonObject::of(['message' => 'vera[tag] private storage or host setup is unavailable.']));
        }
        if ($response !== null) {
            $this->grav->close(new Response($response->status, ['Content-Type' => $response->contentType,'Cache-Control' => $response->cacheControl,'X-Content-Type-Options' => 'nosniff'], $response->body));
        }
    }
    public function onSchedulerInitialized(Event $event): void
    {
        $scheduler = $event['scheduler'];
        if (!$scheduler instanceof Scheduler) {
            throw new \UnexpectedValueException('Native scheduler is unavailable.');
        }
        $scheduler->addFunction(self::class . '::dispatchScheduled', [], 'veratag-sync')->at('* * * * *');
    }
    public static function dispatchScheduled(): void
    {
        NativeRuntimeFactory::create(Grav::instance())->tick();
    }
    public function onOutputGenerated(Event $event): void
    {
        if (PHP_SAPI === 'cli' || $this->isAdmin()) {
            return;
        }
        $request = GravServices::request($this->grav);
        $path = $request->getUri()->getPath();
        if ($request->getMethod() !== 'GET' || str_contains($path, '/veratag/v1/') || str_contains($path, '/.well-known/')) {
            return;
        }
        $page = $event['page'];
        if (!$page instanceof PageInterface) {
            throw new \UnexpectedValueException('Native page is unavailable.');
        }
        if ($page->httpResponseCode() !== 200 || $page->templateFormat() !== 'html') {
            return;
        }
        $output = $this->grav->output;
        if (preg_match('~<html(?:\s|>)~i', $output) !== 1) {
            return;
        }
        try {
            $runtime = NativeRuntimeFactory::create($this->grav);
            $language = GravServices::language($this->grav)->getLanguage();
            if ($language === false) {
                // A site without enabled language negotiation has no server preference.
                $language = '';
            }
            $uri = $path . ($request->getUri()->getQuery() === '' ? '' : '?' . $request->getUri()->getQuery());
            $updated = $runtime->inject($output, $uri, $language, $request->getHeaderLine('Accept-Language'));
            // Avoid storing a visitor-specific response or a response that becomes stale after synchronization.
            $page->cacheControl('private, no-store, max-age=0');
            $this->grav->output = $updated;
        } catch (PersistenceError | StorageError | DecodeError $error) {
            GravServices::log($this->grav)->warning('vera[tag] disclosure delivery unavailable: ' . $error->getMessage());
        }
    }
    public function onApiRegisterRoutes(Event $event): void
    {
        $routes = $event['routes'];
        if (!$routes instanceof ApiRouteCollector) {
            throw new \UnexpectedValueException('Native route collector is unavailable.');
        }
        $handler = [NativeApiController::class,'dispatch'];
        foreach (['host-context','settings','visitor-disclosure-language-settings','verification-file','pull-synchronization/status','raw-disclosures','content-overview','content-overview/page-urls','render-script-sync/status','push-api','push-api/recent'] as $path) {
            $routes->get('/veratag/' . $path, $handler);
        }
        foreach (['settings','host-setup','verification-file','pull-synchronization/run','render-script-sync/pull','unregister-from-channel'] as $path) {
            $routes->post('/veratag/' . $path, $handler);
        }
        foreach (['visitor-disclosure-language-settings','push-api'] as $path) {
            $routes->put('/veratag/' . $path, $handler);
        }
        $routes->patch('/veratag/push-api/enabled', $handler);
        foreach (['verification-file','push-api'] as $path) {
            $routes->delete('/veratag/' . $path, $handler);
        }
    }
    public function onApiSidebarItems(Event $event): void
    {
        $items = $event['items'];
        if (!is_array($items)) {
            throw new \UnexpectedValueException('Native sidebar items are unavailable.');
        }
        $items[] = ['id' => 'veratag','plugin' => 'veratag','label' => 'vera[tag]','icon' => 'fa-tag','route' => '/plugin/veratag','authorize' => ['api.veratag.manage','api.super'],'priority' => 10,'children' => [
            ['id' => 'general','label' => 'General','route' => '/plugin/veratag/general','default' => true],
            ['id' => 'disclosures','label' => 'Content','route' => '/plugin/veratag/disclosures','default' => true],
            ['id' => 'synchronization','label' => 'Synchronization','route' => '/plugin/veratag/synchronization','default' => true],
            ['id' => 'settings','label' => 'Settings','route' => '/plugin/veratag/settings','default' => true],
        ]];
        $event['items'] = $items;
    }
    public function onApiPluginPageInfo(Event $event): void
    {
        if ($event['plugin'] !== 'veratag') {
            return;
        }
        $event['definition'] = ['id' => 'veratag','plugin' => 'veratag','title' => 'vera[tag]','icon' => 'fa-tag','page_type' => 'component','authorize' => 'api.veratag.manage','actions' => []];
    }
}

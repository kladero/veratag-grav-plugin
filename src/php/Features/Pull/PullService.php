<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Pull;

use VeraTag\Grav\Backend\{BackendClient, BackendFailure, Endpoint, StatusSource};
use VeraTag\Grav\Features\Render\RendererService;
use VeraTag\Grav\Model\{DecodeError, JsonObject, PersistenceError, SecretName, SnapshotDecoder, StorageError};
use VeraTag\Grav\Persistence\{SettingsRepository, SiteStorage, SnapshotRepository};

final readonly class PullService
{
    public const int INTERVAL = 2700;

    public function __construct(
        private SiteStorage $storage,
        private SettingsRepository $settings,
        private SnapshotRepository $snapshots,
        private BackendClient $backend,
        private RendererService $renderers
    ) {
    }

    public static function initialStatus(): JsonObject
    {
        return self::attempt(false, 0, '', StatusSource::Local, '', null, '');
    }

    private static function attempt(bool $ok, int $code, string $text, StatusSource $source, string $message, ?int $count, string $at): JsonObject
    {
        return JsonObject::of(['ok' => $ok,'httpResponseCode' => $code,'httpStatusText' => $text,'statusSource' => $source->value,
            'message' => $message,'updated_at' => $at,'receivedDisclosureEntryCount' => $count]);
    }

    // Caller owns the site operation lock.
    public function run(): JsonObject
    {
        $code = 0;
        $text = '';
        try {
            $result = $this->backend->request(Endpoint::Pull, 'GET', $this->storage->secrets->get(SecretName::ApiKey));
            $code = $result->code;
            $text = $result->statusText;
            $raw = $this->backend->json($result);
            try {
                $snapshot = (new SnapshotDecoder())->decode($raw);
            } catch (DecodeError $error) {
                throw new BackendFailure($error->getMessage(), StatusSource::Backend, $code, $text);
            }
            $this->storage->database->transaction(function () use ($raw): void {
                $this->settings->set('channel', $raw->object('channelDetails'));
                $this->settings->set('connected', true);
            });
            $this->snapshots->replace($raw, $snapshot);
            $attempt = self::attempt(
                true,
                $code,
                $text,
                StatusSource::Backend,
                'Pull synchronization completed successfully.',
                $snapshot->countRegisteredContentItems(),
                gmdate('c')
            );
        } catch (BackendFailure $error) {
            $attempt = self::attempt(false, $error->httpCode, $error->httpText, $error->source, $error->getMessage(), null, gmdate('c'));
        } catch (PersistenceError | StorageError $error) {
            $attempt = self::attempt(false, $code, $text, StatusSource::Local, $error->getMessage(), null, gmdate('c'));
        }
        $this->storage->database->transaction(function () use ($attempt): void {
            $this->settings->set('pull_status', $attempt);
            $this->settings->set('pull_due', time() + self::INTERVAL);
            if ($attempt->boolean('ok')) {
                $this->settings->set('render_due', time());
            }
        });
        if ($attempt->boolean('ok')) {
            $this->renderers->reconcileAll();
            $this->settings->set('render_due', time() + self::INTERVAL);
        }
        return $attempt;
    }

    public function initializeSchedule(): void
    {
        $now = time();
        if ($this->settings->number('pull_due') === null) {
            $this->settings->set('pull_due', $now);
        }
        if ($this->settings->number('render_due') === null) {
            $this->settings->set('render_due', $now + self::INTERVAL);
        }
    }

    public function runPullDue(): void
    {
        $this->initializeSchedule();
        $due = $this->settings->number('pull_due');
        if ($due !== null && $due <= time()) {
            $this->run();
        }
    }

    public function runDue(): void
    {
        $this->runPullDue();
        $rendererDue = $this->settings->number('render_due');
        if ($rendererDue !== null && $rendererDue <= time()) {
            $this->renderers->reconcileAll();
            $this->settings->set('render_due', time() + self::INTERVAL);
        }
    }

    public function status(): JsonObject
    {
        $last = $this->settings->object('pull_status') ?? self::initialStatus();
        $due = $this->settings->number('pull_due');
        return JsonObject::of(['entryCount' => $last->nullableInteger('receivedDisclosureEntryCount'),
            'lastPullSynchronizationStatus' => $last,'nextPullSynchronizationAt' => $due === null ? null : gmdate('c', $due),
            'storedContentCount' => $this->storage->database->integer('SELECT count(*) FROM content_items'),
            'storedContentSynchronizedAt' => $this->storage->database->optionalText('SELECT fetched_at FROM batches ORDER BY id DESC LIMIT 1')]);
    }
}

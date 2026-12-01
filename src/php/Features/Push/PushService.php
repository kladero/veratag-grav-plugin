<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Push;

use VeraTag\Grav\Features\Render\RendererService;
use VeraTag\Grav\Features\Reset\ResetService;
use VeraTag\Grav\Model\{ChannelDetails, ContentId, ContentItem, DecodeError, JsonObject, LanguageMode, LanguageTag, PageUrl};
use VeraTag\Grav\Persistence\{DictionaryKind, SettingsRepository, SiteStorage, SnapshotRepository};

final readonly class PushService
{
    public function __construct(
        private SiteStorage $storage,
        private SettingsRepository $settings,
        private SnapshotRepository $snapshots,
        private RendererService $renderers,
        private ResetService $reset
    ) {
    }

    public function apply(PushEnvelope $envelope): void
    {
        $instruction = PushInstruction::tryFrom($envelope->instruction);
        if ($instruction === null) {
            throw new DecodeError('Unsupported push instruction: ' . $envelope->instruction . '.');
        }
        if ($instruction === PushInstruction::ChannelDelete) {
            $this->reset->channelDeleted();
            return;
        }
        $this->storage->database->transaction(function () use ($instruction, $envelope): void {
            $data = $envelope->data;
            $previous = $this->snapshots->dictionaries->referenced();
            $affected = [];
            switch ($instruction) {
                case PushInstruction::ContentUpsert:
                    $item = ContentItem::fromJson($data->object('content'));
                    $this->snapshots->upsertMaps($data);
                    $affected[] = $this->snapshots->upsert(new PageUrl(trim($data->string('pageUrl'))), $item);
                    $affected = array_merge($affected, $this->affectedByMaps($data));
                    break;
                case PushInstruction::ContentDelete:
                    $this->snapshots->delete(new PageUrl(trim($data->string('pageUrl'))), new ContentId(trim($data->string('contentId'))));
                    break;
                case PushInstruction::ConfigurationUpsert:
                    $this->snapshots->upsertMaps($data);
                    $this->snapshots->dictionaries->upsert(DictionaryKind::Configuration, trim($data->string('configurationRef')), $data->object('configuration'));
                    $affected = array_merge($affected, $this->snapshots->affectedByDictionary(DictionaryKind::Configuration, trim($data->string('configurationRef'))));
                    $affected = array_merge($affected, $this->affectedByMaps($data));
                    break;
                case PushInstruction::ConfigurationDelete:
                    $this->snapshots->dictionaries->delete(DictionaryKind::Configuration, trim($data->string('configurationRef')));
                    break;
                case PushInstruction::PlacementUpsert:
                    $this->snapshots->dictionaries->upsert(DictionaryKind::Placement, trim($data->string('placementRef')), $data->object('placement'));
                    $affected = array_merge($affected, $this->snapshots->affectedByDictionary(DictionaryKind::Placement, trim($data->string('placementRef'))));
                    break;
                case PushInstruction::PlacementDelete:
                    $this->snapshots->dictionaries->delete(DictionaryKind::Placement, trim($data->string('placementRef')));
                    break;
                case PushInstruction::TemplateUpsert:
                    $this->snapshots->dictionaries->upsert(DictionaryKind::TextTemplate, trim($data->string('textTemplateRef')), $data->object('textTemplate'));
                    $affected = array_merge($affected, $this->snapshots->affectedByDictionary(DictionaryKind::TextTemplate, trim($data->string('textTemplateRef'))));
                    break;
                case PushInstruction::TemplateDelete:
                    $this->snapshots->dictionaries->delete(DictionaryKind::TextTemplate, trim($data->string('textTemplateRef')));
                    break;
                case PushInstruction::ChannelUpsert:
                    $this->channelUpsert($data);
                    break;
                default:
                    throw new \LogicException('Reset must run outside incremental transaction.');
            }
            $this->snapshots->dictionaries->collectDetached($previous);
            if ($instruction !== PushInstruction::ChannelUpsert) {
                $this->snapshots->reconcile(array_values(array_unique($affected)));
            }
        });
        if ($instruction !== PushInstruction::ChannelUpsert) {
            $this->renderers->reconcileAll();
        }
    }

    /** @return list<int> */
    private function affectedByMaps(JsonObject $data): array
    {
        $affected = [];
        foreach (DictionaryKind::cases() as $kind) {
            if (!$data->has($kind->memberName())) {
                continue;
            }
            foreach ($data->object($kind->memberName())->members as $entry) {
                $affected = array_merge($affected, $this->snapshots->affectedByDictionary($kind, $entry->name));
            }
        }
        return array_values(array_unique($affected));
    }

    private function channelUpsert(JsonObject $data): void
    {
        $channel = $this->settings->object('channel') ?? JsonObject::of(['displayName' => '','paths' => SnapshotRepository::emptyPaths(),
            'pushApiStatus' => null,'visitorPreferredDisclosureLanguageMode' => '','visitorFallbackDisclosureLanguageBcp47' => '']);
        $channel = $channel->with('displayName', trim($data->string('displayName')));
        $mode = $data->has('visitorPreferredDisclosureLanguageMode');
        $fallback = $data->has('visitorFallbackDisclosureLanguageBcp47');
        if ($mode && $fallback) {
            $modeValue = $data->string('visitorPreferredDisclosureLanguageMode');
            $fallbackValue = $data->string('visitorFallbackDisclosureLanguageBcp47');
            if ($modeValue !== '' && $fallbackValue !== '') {
                if (LanguageMode::tryFrom($modeValue) === null) {
                    throw new DecodeError('Unsupported disclosure language mode.');
                }
                LanguageTag::fallback($fallbackValue);
                $channel = $channel->with('visitorPreferredDisclosureLanguageMode', $modeValue)
                    ->with('visitorFallbackDisclosureLanguageBcp47', $fallbackValue);
            }
        }
        $this->settings->set('channel', $channel);
    }

    public function receipt(PushEnvelope $envelope, bool $ok, ?string $message): void
    {
        $this->storage->database->transaction(function () use ($envelope, $ok, $message): void {
            $this->settings->set('push_last_received', gmdate('c'));
            $this->storage->database->execute('INSERT INTO push_received_log(received_at,instruction,ref_value,applied_successfully,error_message) '
                . 'VALUES(:at,:instruction,:ref,:ok,:message)', ['at' => gmdate('c'),'instruction' => $envelope->instruction,
                    'ref' => $envelope->ref,'ok' => $ok ? 1 : 0,'message' => $message]);
        });
    }
}

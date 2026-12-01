<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class ChannelDetails
{
    public function __construct(
        public string $displayName,
        public ChannelPaths $paths,
        public LanguageSettings $language,
        public ?EmbeddedPushStatus $pushStatus,
    ) {
    }

    public static function fromJson(JsonObject $value): self
    {
        $mode = LanguageMode::tryFrom($value->string('visitorPreferredDisclosureLanguageMode'));
        if ($mode === null) {
            throw new DecodeError('Unknown disclosure language mode.');
        }
        $embedded = $value->has('pushApiStatus') ? $value->get('pushApiStatus') : null;
        if ($embedded !== null && !$embedded instanceof JsonObject) {
            throw new DecodeError('Invalid embedded push status.');
        }
        return new self(
            trim($value->string('displayName')),
            ChannelPaths::fromJson($value->object('paths')),
            new LanguageSettings($mode, LanguageTag::fallback($value->string('visitorFallbackDisclosureLanguageBcp47'))),
            $embedded === null ? null : EmbeddedPushStatus::fromJson($embedded)
        );
    }
}

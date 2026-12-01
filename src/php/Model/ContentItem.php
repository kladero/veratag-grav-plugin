<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class ContentItem
{
    /** @param list<Issue> $issues */
    public function __construct(
        public ContentId $id,
        public string $contentType,
        public string $contentHtmlTag,
        public JsonObject|JsonList|string|int|float|bool|null $contentDisplay,
        public ?string $disclosureType,
        public ?DictionaryRef $configurationRef,
        public ?bool $shouldBeDisclosed,
        public array $issues,
    ) {
    }

    public static function fromJson(JsonObject $value): self
    {
        $reference = $value->nullableString('configurationRef');
        return new self(
            new ContentId(trim($value->string('contentId'))),
            trim($value->string('contentType')),
            trim($value->string('contentHtmlTag')),
            $value->get('contentDisplay'),
            $value->nullableString('disclosureType'),
            $reference === null || trim($reference) === '' ? null : new DictionaryRef(trim($reference)),
            $value->nullableBoolean('shouldBeDisclosed'),
            Issue::readList($value->list('issues'))
        );
    }
}

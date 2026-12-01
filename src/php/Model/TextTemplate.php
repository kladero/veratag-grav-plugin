<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class TextTemplate
{
    /**
     * @param array<string,string> $texts
     * @param list<Issue> $issues
     */
    public function __construct(
        public DictionaryRef $ref,
        public string $name,
        public array $texts,
        public array $issues,
    ) {
    }

    public static function fromJson(DictionaryRef $ref, JsonObject $value): self
    {
        $texts = [];
        foreach ($value->object('texts')->members as $translation) {
            $language = new LanguageTag($translation->name);
            if (!is_string($translation->value)) {
                throw new DecodeError('Invalid template translation.');
            }
            $texts[$language->value] = $translation->value;
        }
        return new self($ref, $value->string('name'), $texts, Issue::readList($value->list('issues')));
    }
}

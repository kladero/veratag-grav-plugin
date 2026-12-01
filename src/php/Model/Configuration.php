<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class Configuration
{
    /**
     * @param list<DictionaryRef> $placementRefs
     * @param array<string, array<string, SlotValue>> $slots
     * @param list<Issue> $issues
     */
    public function __construct(
        public DictionaryRef $ref,
        public string $name,
        public array $placementRefs,
        public array $slots,
        public array $issues,
    ) {
    }

    public static function fromJson(DictionaryRef $ref, JsonObject $value): self
    {
        $placements = [];
        foreach ($value->list('placementRefs')->values as $placement) {
            if (!is_string($placement)) {
                throw new DecodeError('Invalid placement reference.');
            }
            $placements[] = new DictionaryRef($placement);
        }
        $slots = [];
        foreach ($value->object('slots')->members as $slot) {
            if (trim($slot->name) === '' || is_numeric($slot->name) || !$slot->value instanceof JsonObject) {
                throw new DecodeError('Invalid slot definition.');
            }
            $translations = [];
            foreach ($slot->value->members as $translation) {
                $language = new LanguageTag($translation->name);
                if (!$translation->value instanceof JsonObject) {
                    throw new DecodeError('Invalid slot translation.');
                }
                $translations[$language->value] = SlotValue::fromJson($translation->value);
            }
            $slots[$slot->name] = $translations;
        }
        return new self($ref, $value->string('name'), $placements, $slots, Issue::readList($value->list('issues')));
    }
}

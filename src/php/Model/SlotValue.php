<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class SlotValue
{
    public function __construct(public ?string $custom, public ?DictionaryRef $templateRef)
    {
        if (($custom === null) === ($templateRef === null)) {
            throw new DecodeError('Slot requires exactly one text or template reference.');
        }
    }

    public static function fromJson(JsonObject $value): self
    {
        if (count($value->members) !== 1) {
            throw new DecodeError('Slot requires exactly one source.');
        }
        if ($value->has('custom')) {
            return new self($value->string('custom'), null);
        }
        return new self(null, new DictionaryRef($value->string('templateRef')));
    }
}

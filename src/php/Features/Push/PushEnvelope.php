<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Push;

use VeraTag\Grav\Model\{DecodeError, JsonObject};

final readonly class PushEnvelope
{
    public function __construct(public string $instruction, public JsonObject $data, public ?string $ref)
    {
    }

    public static function fromJson(JsonObject $payload): self
    {
        $instruction = trim($payload->string('instruction'));
        if ($instruction === '') {
            throw new DecodeError('Push instruction is required.');
        }
        $data = $payload->object('data');
        $ref = null;
        foreach (['configurationRef','placementRef','textTemplateRef','contentId','channelPublicId'] as $name) {
            if ($data->has($name) && is_string($value = $data->get($name)) && trim($value) !== '') {
                $ref = trim($value);
                break;
            }
        }
        if ($ref === null && $instruction === PushInstruction::ContentUpsert->value && $data->has('content')) {
            $content = $data->get('content');
            if ($content instanceof JsonObject && $content->has('contentId') && is_string($id = $content->get('contentId'))) {
                $ref = trim($id);
            }
        }
        return new self($instruction, $data, $ref);
    }
}

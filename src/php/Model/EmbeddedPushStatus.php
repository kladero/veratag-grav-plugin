<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class EmbeddedPushStatus
{
    public function __construct(
        public bool $configured,
        public bool $enabled,
        public bool $hasSecret,
        public ?string $secretStub,
        public ?string $lastPushAttemptAt,
        public ?PushAttemptStatus $lastPushAttemptStatus,
        public ?string $lastPushAttemptStatusMessage,
        public ?string $lastSuccessfulPushAt,
        public ?string $lastSuccessfulPushMessage,
    ) {
    }

    public static function fromJson(JsonObject $value): self
    {
        $status = $value->nullableString('lastPushAttemptStatus');
        $parsed = $status === null ? null : PushAttemptStatus::tryFrom($status);
        if ($status !== null && $parsed === null) {
            throw new DecodeError('Unknown push attempt status.');
        }
        return new self(
            $value->boolean('configured'),
            $value->boolean('enabled'),
            $value->boolean('hasSecret'),
            $value->nullableString('secretStub'),
            $value->nullableString('lastPushAttemptAt'),
            $parsed,
            $value->nullableString('lastPushAttemptStatusMessage'),
            $value->nullableString('lastSuccessfulPushAt'),
            $value->nullableString('lastSuccessfulPushMessage')
        );
    }
}

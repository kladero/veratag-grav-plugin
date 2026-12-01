<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class Issue
{
    public function __construct(
        public ?int $id,
        public string $reason,
        public IssueImpact $impact,
        public string $message,
        public ?string $detectedAt,
    ) {
        if ($reason === '' || ($id !== null && $id < 0)) {
            throw new DecodeError('Invalid issue identity.');
        }
    }

    public static function fromJson(JsonObject $value): self
    {
        $impact = IssueImpact::tryFrom($value->string('impact'));
        if ($impact === null) {
            throw new DecodeError('Unknown issue impact.');
        }
        return new self(
            $value->has('id') ? $value->nullableInteger('id') : null,
            trim($value->string('reason')),
            $impact,
            $value->string('message'),
            $value->has('detectedAt') ? $value->nullableString('detectedAt') : null,
        );
    }

    /** @return list<self> */
    public static function readList(JsonList $value): array
    {
        $issues = [];
        foreach ($value->values as $issue) {
            if (!$issue instanceof JsonObject) {
                throw new DecodeError('Issue must be an object.');
            }
            $issues[] = self::fromJson($issue);
        }
        return $issues;
    }
}

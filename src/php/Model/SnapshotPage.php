<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class SnapshotPage
{
    /** @param list<ContentItem> $content */
    public function __construct(public PageUrl $pageUrl, public array $content)
    {
    }

    public static function fromJson(JsonObject $value): self
    {
        $items = [];
        $ids = [];
        foreach ($value->list('content')->values as $item) {
            if (!$item instanceof JsonObject) {
                throw new DecodeError('Content item must be an object.');
            }
            $decoded = ContentItem::fromJson($item);
            if (in_array($decoded->id->value, $ids, true)) {
                throw new DecodeError('Duplicate content identity on page.');
            }
            $ids[] = $decoded->id->value;
            $items[] = $decoded;
        }
        return new self(new PageUrl(trim($value->string('pageUrl'))), $items);
    }
}

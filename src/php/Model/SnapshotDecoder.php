<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final class SnapshotDecoder
{
    public function decode(JsonObject|JsonList|string|int|float|bool|null $value): PullSnapshot
    {
        if (!$value instanceof JsonObject) {
            throw new DecodeError('Pull response must be an object.');
        }
        $configurations = [];
        foreach ($value->object('configurations')->members as $member) {
            if (!$member->value instanceof JsonObject) {
                throw new DecodeError('Configuration must be an object.');
            }
            $configurations[] = Configuration::fromJson(new DictionaryRef($member->name), $member->value);
        }
        $placements = [];
        foreach ($value->object('placements')->members as $member) {
            if (!$member->value instanceof JsonObject) {
                throw new DecodeError('Placement must be an object.');
            }
            $placements[] = Placement::fromJson(new DictionaryRef($member->name), $member->value);
        }
        $templates = [];
        foreach ($value->object('textTemplates')->members as $member) {
            if (!$member->value instanceof JsonObject) {
                throw new DecodeError('Text template must be an object.');
            }
            $templates[] = TextTemplate::fromJson(new DictionaryRef($member->name), $member->value);
        }
        $pages = [];
        $urls = [];
        foreach ($value->list('pages')->values as $page) {
            if (!$page instanceof JsonObject) {
                throw new DecodeError('Page must be an object.');
            }
            $decoded = SnapshotPage::fromJson($page);
            if (in_array($decoded->pageUrl->value, $urls, true)) {
                throw new DecodeError('Duplicate page URL.');
            }
            $urls[] = $decoded->pageUrl->value;
            $pages[] = $decoded;
        }
        return new PullSnapshot(
            ChannelDetails::fromJson($value->object('channelDetails')),
            $configurations,
            $placements,
            $templates,
            $pages
        );
    }
}

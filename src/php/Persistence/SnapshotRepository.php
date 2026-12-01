<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

use VeraTag\Grav\Model\{ContentId, ContentItem, DecodeError, JsonDecoder, JsonEncoder, JsonList, JsonObject,
    PageUrl, PersistenceError, PullSnapshot, SnapshotDecoder};

final readonly class SnapshotRepository
{
    public DictionaryRepository $dictionaries;
    private SettingsRepository $settings;

    public function __construct(private Database $db)
    {
        $this->dictionaries = new DictionaryRepository($db);
        $this->settings = new SettingsRepository($db);
    }

    public function read(): ?PullSnapshot
    {
        $channel = $this->settings->object('channel');
        if (
            $channel === null || !$channel->has('visitorPreferredDisclosureLanguageMode') || !$channel->has('visitorFallbackDisclosureLanguageBcp47')
            || $channel->string('visitorPreferredDisclosureLanguageMode') === ''
            || $channel->string('visitorFallbackDisclosureLanguageBcp47') === ''
        ) {
            return null;
        }
        return (new SnapshotDecoder())->decode($this->raw(false)->with('channelDetails', $channel));
    }

    public function raw(bool $aggregateIssues = true): JsonObject
    {
        $issues = $aggregateIssues ? "json((SELECT json_group_array(json_object('id',i.id,'reason',i.reason,"
            . "'impact',i.impact,'message',i.message,'detectedAt',i.detected_at)) FROM content_item_issues i WHERE i.content_item_id=c.id))"
            : 'json(c.own_issues)';
        $sql = "SELECT json_group_array(json_object('pageUrl',p.page_url,'content',json((SELECT json_group_array("
            . "json_object('contentId',c.content_id,'contentType',c.content_type,'contentHtmlTag',c.content_html_tag,"
            . "'contentDisplay',json(c.content_display),'disclosureType',c.disclosure_type,'configurationRef',c.configuration_ref,"
            . "'shouldBeDisclosed',json(CASE WHEN c.configuration_ref IS NULL THEN 'null' WHEN c.is_disclosed=1 THEN 'true' ELSE 'false' END),"
            . "'issues'," . $issues . ")) FROM content_items c WHERE c.page_id=p.id)))) FROM pages p";
        $pages = $this->decodeList($this->db->optionalText($sql));
        $channel = $this->settings->object('channel');
        $details = $channel === null ? JsonObject::of(['displayName' => null,'paths' => self::emptyPaths(),'pushApiStatus' => null])
            : $channel->without('visitorPreferredDisclosureLanguageMode')->without('visitorFallbackDisclosureLanguageBcp47');
        if (!$details->has('pushApiStatus')) {
            $details = $details->with('pushApiStatus', null);
        }
        return JsonObject::of(['channelDetails' => $details,'configurations' => $this->dictionaries->read(DictionaryKind::Configuration),
            'placements' => $this->dictionaries->read(DictionaryKind::Placement),'textTemplates' => $this->dictionaries->read(DictionaryKind::TextTemplate),
            'pages' => $pages]);
    }

    public static function emptyPaths(): JsonObject
    {
        return JsonObject::of(['channelDashboardPath' => '','channelDisclosureConfigurationsPath' => '',
            'channelDisclosureTextTemplatesPath' => '','channelDisclosurePlacementsPath' => '',
            'channelContentManagementPath' => '','channelSettingsPath' => '']);
    }

    public function replace(JsonObject $raw, PullSnapshot $snapshot): void
    {
        $this->db->transaction(function () use ($raw, $snapshot): void {
            $previous = $this->dictionaries->referenced();
            $this->db->execute('DELETE FROM batches');
            $this->db->execute(
                'INSERT INTO batches(fetched_at,received_content_count,payload_hash) VALUES(:at,:count,:hash)',
                ['at' => gmdate('c'),'count' => $snapshot->countRegisteredContentItems(),
                'hash' => hash(
                    'sha256',
                    (new JsonEncoder())->encode($raw)
                )]
            );
            $batch = $this->db->insertId();
            $this->upsertMaps($raw);
            foreach ($snapshot->pages as $page) {
                $this->db->execute(
                    'INSERT INTO pages(disclosure_fetch_id,page_url) VALUES(:batch,:url)',
                    ['batch' => $batch,'url' => $page->pageUrl->value]
                );
                $id = $this->db->insertId();
                foreach ($page->content as $item) {
                    $this->writeContent($id, $item);
                }
            }
            $this->dictionaries->collectDetached($previous);
            $this->reconcile();
        });
    }

    public function upsertMaps(JsonObject $value): void
    {
        foreach (DictionaryKind::cases() as $kind) {
            if (!$value->has($kind->memberName())) {
                continue;
            }
            foreach ($value->object($kind->memberName())->members as $entry) {
                if (!$entry->value instanceof JsonObject) {
                    throw new DecodeError('Dictionary entry must be an object.');
                }
                $this->dictionaries->upsert($kind, $entry->name, $entry->value);
            }
        }
    }

    public function upsert(PageUrl $page, ContentItem $item): int
    {
        $batch = $this->db->integer('SELECT coalesce(max(id),0) FROM batches');
        if ($batch === 0) {
            $this->db->execute(
                'INSERT INTO batches(fetched_at,received_content_count,payload_hash) VALUES(:at,0,NULL)',
                ['at' => gmdate('c')]
            );
            $batch = $this->db->insertId();
        }
        $this->db->execute(
            'INSERT INTO pages(disclosure_fetch_id,page_url) VALUES(:batch,:url) ON CONFLICT(page_url) DO NOTHING',
            ['batch' => $batch,'url' => $page->value]
        );
        $id = $this->db->integer('SELECT id FROM pages WHERE page_url=:url', ['url' => $page->value]);
        $this->writeContent($id, $item);
        return $this->db->integer('SELECT id FROM content_items WHERE page_id=:page AND content_id=:id', ['page' => $id,'id' => $item->id->value]);
    }

    public function delete(PageUrl $page, ContentId $id): void
    {
        $this->db->execute(
            'DELETE FROM content_items WHERE content_id=:id AND page_id=(SELECT id FROM pages WHERE page_url=:url)',
            ['id' => $id->value,'url' => $page->value]
        );
    }

    private function writeContent(int $pageId, ContentItem $item): void
    {
        $encoder = new JsonEncoder();
        $issues = [];
        foreach ($item->issues as $issue) {
            $issues[] = JsonObject::of(['reason' => $issue->reason,'impact' => $issue->impact->value,
                'message' => $issue->message,'detectedAt' => $issue->detectedAt ?? gmdate('c')]);
        }
        $this->db->execute('INSERT INTO content_items(page_id,content_id,content_type,content_html_tag,content_display,'
            . 'is_disclosed,disclosure_type,configuration_ref,own_issues) VALUES(:page,:id,:type,:tag,:display,:disclosed,:disclosure,:ref,:issues) '
            . 'ON CONFLICT(page_id,content_id) DO UPDATE SET content_type=excluded.content_type,content_html_tag=excluded.content_html_tag,'
            . 'content_display=excluded.content_display,is_disclosed=excluded.is_disclosed,disclosure_type=excluded.disclosure_type,'
            . 'configuration_ref=excluded.configuration_ref,own_issues=excluded.own_issues', [
                'page' => $pageId,'id' => $item->id->value,'type' => $item->contentType,'tag' => $item->contentHtmlTag,
                'display' => $encoder->encode($item->contentDisplay),'disclosed' => $item->shouldBeDisclosed === true ? 1 : 0,
                'disclosure' => $item->disclosureType,'ref' => $item->configurationRef?->value,'issues' => $encoder->encode(new JsonList($issues)),
            ]);
    }

    /** @return list<int> */
    public function affectedByDictionary(DictionaryKind $kind, string $ref): array
    {
        $sql = match ($kind) {
            DictionaryKind::Configuration => 'SELECT id FROM content_items WHERE configuration_ref=:ref',
            DictionaryKind::Placement => 'SELECT DISTINCT c.id FROM content_items c JOIN configurations d ON d.ref=c.configuration_ref '
                . 'JOIN json_each(d.placement_refs) p WHERE p.value=:ref',
            DictionaryKind::TextTemplate => "SELECT DISTINCT c.id FROM content_items c JOIN configurations d ON d.ref=c.configuration_ref "
                . "JOIN json_each(d.slots) s JOIN json_each(s.value) t WHERE json_extract(t.value,'$.templateRef')=:ref",
        };
        $rows = $this->db->execute($sql, ['ref' => $ref]);
        $ids = [];
        while (($id = $rows->fetchColumn()) !== false) {
            if (!is_int($id)) {
                throw new PersistenceError('Invalid affected content row.');
            }
            $ids[] = $id;
        }
        return $ids;
    }

    /** @param list<int>|null $affected null means a full snapshot; empty means no issue fanout. */
    public function reconcile(?array $affected = null): void
    {
        $selection = $affected === null ? null : (new JsonEncoder())->encode(new JsonList($affected));
        $parameters = ['affected' => $selection];
        if ($affected !== []) {
            $this->db->execute('DELETE FROM content_item_issues WHERE :affected IS NULL OR content_item_id IN (SELECT value FROM json_each(:affected))', $parameters);
            $this->db->execute(<<<'SQL'
                INSERT INTO content_item_issues(content_item_id,reason,impact,message,detected_at)
                WITH tier_issues AS (
                  SELECT c.id AS item,j.value AS issue FROM content_items c,json_each(c.own_issues) j
                  UNION ALL
                  SELECT c.id,j.value FROM content_items c JOIN configurations d ON d.ref=c.configuration_ref,json_each(d.issues) j
                  UNION ALL
                  SELECT c.id,j.value FROM content_items c JOIN configurations d ON d.ref=c.configuration_ref,
                    json_each(d.placement_refs) r JOIN placements p ON p.ref=r.value,json_each(p.issues) j
                  UNION ALL
                  SELECT c.id,j.value FROM content_items c JOIN configurations d ON d.ref=c.configuration_ref
                    JOIN text_templates t ON t.ref IN (SELECT json_extract(v.value,'$.templateRef')
                      FROM json_each(d.slots) s,json_each(s.value) v WHERE json_type(v.value,'$.templateRef')='text'),json_each(t.issues) j
                ) SELECT item,json_extract(issue,'$.reason'),json_extract(issue,'$.impact'),json_extract(issue,'$.message'),
                  CASE WHEN julianday(json_extract(issue,'$.detectedAt')) IS NULL THEN strftime('%Y-%m-%dT%H:%M:%SZ','now')
                    ELSE json_extract(issue,'$.detectedAt') END FROM tier_issues
                  WHERE :affected IS NULL OR item IN (SELECT value FROM json_each(:affected))
                SQL, $parameters);
        }
        $this->db->execute('DELETE FROM content_overview');
        $this->db->execute('INSERT INTO content_overview(disclosure_fetch_id,registered_content_count,configured_content_count,unconfigured_content_count) '
            . 'SELECT b.id,count(c.id),count(c.configuration_ref),count(c.id)-count(c.configuration_ref) FROM batches b '
            . 'LEFT JOIN pages p ON p.disclosure_fetch_id=b.id LEFT JOIN content_items c ON c.page_id=p.id GROUP BY b.id');
    }

    private function decodeList(?string $value): JsonList
    {
        $result = $value === null ? null : (new JsonDecoder())->decode($value);
        if (!$result instanceof JsonList) {
            throw new PersistenceError('Invalid stored list.');
        }
        return $result;
    }
}

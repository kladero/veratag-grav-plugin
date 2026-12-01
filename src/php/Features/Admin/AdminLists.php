<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Admin;

use VeraTag\Grav\Model\{DecodeError,JsonDecoder,JsonList,JsonObject,PersistenceError};
use VeraTag\Grav\Persistence\Database;

final readonly class AdminLists
{
    public function __construct(private Database $db)
    {
    }
    public function content(AdminQuery $q): JsonObject
    {
        $where = [];
        $args = [];
        $search = trim($q->text('searchText'));
        if ($search !== '') {
            $args['search'] = '%' . strtr($search, ['\\' => '\\\\','%' => '\\%','_' => '\\_']) . '%';
            $where[] = "(c.content_id LIKE :search ESCAPE '\\' OR json_extract(c.content_display,'$.text') LIKE :search ESCAPE '\\' OR json_extract(c.content_display,'$.caption') LIKE :search ESCAPE '\\')";
        }
        foreach (['contentType' => 'c.content_type','disclosureType' => 'c.disclosure_type','pageUrl' => 'p.page_url'] as $name => $column) {
            $list = $q->list($name);
            $marks = [];
            foreach ($list as $i => $value) {
                $key = $name . $i;
                $args[$key] = $value;
                $marks[] = ':' . $key;
            }
            if ($marks !== []) {
                $where[] = $column . ' IN (' . implode(',', $marks) . ')';
            }
        }
        $flag = $q->text('isDisclosed');
        if ($flag !== '') {
            if (!in_array($flag, ['true','false'], true)) {
                throw new DecodeError('Invalid isDisclosed filter.');
            } $where[] = 'c.is_disclosed=:disclosed';
            $args['disclosed'] = $flag === 'true' ? 1 : 0;
        }
        $impact = [];
        foreach ($q->list('issueImpact') as $i => $value) {
            if ($value === 'none') {
                $impact[] = 'NOT EXISTS(SELECT 1 FROM content_item_issues i WHERE i.content_item_id=c.id)';
            } elseif (in_array($value, ['action_required','action_recommended'], true)) {
                $key = 'impact' . $i;
                $args[$key] = $value;
                $impact[] = 'EXISTS(SELECT 1 FROM content_item_issues i WHERE i.content_item_id=c.id AND i.impact=:' . $key . ')';
            } else {
                throw new DecodeError('Invalid issue impact.');
            }
        }
        if ($impact !== []) {
            $where[] = '(' . implode(' OR ', $impact) . ')';
        }
        $from = ' FROM content_items c JOIN pages p ON p.id=c.page_id LEFT JOIN configurations d ON d.ref=c.configuration_ref' . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));
        $sort = ContentSort::tryFrom($q->text('sortBy', 'ADDED_ORDER'));
        $dir = $q->text('sortDir', 'desc');
        if ($sort === null || !in_array($dir, ['asc','desc'], true)) {
            throw new DecodeError('Invalid content sort.');
        }
        $number = $q->positive('pageNumber', 1, 2147483647);
        $size = $q->positive('pageSize', 15, 100);
        $count = $this->db->integer('SELECT count(*)' . $from, $args);
        $args['size'] = $size;
        $args['offset'] = ($number - 1) * $size;
        $select = "SELECT json_object('id',c.content_id,'pageUrl',p.page_url,'contentType',c.content_type,'contentHtmlTag',c.content_html_tag,'contentDisplay',json(c.content_display),'disclosureType',c.disclosure_type,'configurationRef',c.configuration_ref,'configurationName',d.name,'isDisclosed',json(CASE WHEN c.configuration_ref IS NULL THEN 'null' WHEN c.is_disclosed=1 THEN 'true' ELSE 'false' END),'issues',json((SELECT json_group_array(json_object('id',i.id,'reason',i.reason,'impact',i.impact,'message',i.message,'detectedAt',i.detected_at)) FROM content_item_issues i WHERE i.content_item_id=c.id))) AS row";
        return $this->page($this->rows($select . $from . ' ORDER BY ' . $sort->column() . ' ' . $dir . ', c.id ASC LIMIT :size OFFSET :offset', $args), $count, $number, $size);
    }
    public function pageUrls(): JsonObject
    {
        return JsonObject::of(['pageUrls' => $this->rows("SELECT json_object('pageUrl',p.page_url,'contentCount',count(c.id)) AS row FROM pages p JOIN content_items c ON c.page_id=p.id GROUP BY p.id ORDER BY p.page_url", [])]);
    }
    public function receipts(AdminQuery $q): JsonObject
    {
        $number = $q->positive('pageNumber', 1, 2147483647);
        $size = $q->positive('pageSize', 5, 200);
        $count = $this->db->integer('SELECT count(*) FROM push_received_log');
        return $this->page($this->rows("SELECT json_object('id',id,'receivedAt',received_at,'instruction',instruction,'ref',ref_value,'appliedSuccessfully',json(CASE WHEN applied_successfully=1 THEN 'true' ELSE 'false' END),'errorMessage',error_message) AS row FROM push_received_log ORDER BY id DESC LIMIT :size OFFSET :offset", ['size' => $size,'offset' => ($number - 1) * $size]), $count, $number, $size);
    }
    /** @param array<string,string|int|null> $args */
    private function rows(string $sql, array $args): JsonList
    {
        $stmt = $this->db->execute($sql, $args);
        $rows = [];
        $decoder = new JsonDecoder();
        while (($raw = $stmt->fetchColumn()) !== false) {
            if (!is_string($raw)) {
                throw new PersistenceError('Invalid stored row.');
            } $value = $decoder->decode($raw);
            if (!$value instanceof JsonObject) {
                throw new PersistenceError('Invalid stored row shape.');
            } $rows[] = $value;
        }
        return new JsonList($rows);
    }
    private function page(JsonList $rows, int $count, int $number, int $size): JsonObject
    {
        $pages = intdiv($count + $size - 1, $size);
        $length = count($rows->values);
        return JsonObject::of(['content' => $rows,'totalPages' => $pages,'totalElements' => $count,'pageNumber' => $number - 1,'pageSize' => $size,'first' => $number === 1,'last' => $number >= $pages,'numberOfElements' => $length,'empty' => $length === 0]);
    }
}

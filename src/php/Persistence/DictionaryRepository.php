<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

use VeraTag\Grav\Model\{Configuration, DictionaryRef, Issue, JsonDecoder, JsonEncoder, JsonList, JsonObject, Placement,
    TextTemplate, PersistenceError};

final readonly class DictionaryRepository
{
    public function __construct(private Database $db)
    {
    }

    public function read(DictionaryKind $kind): JsonObject
    {
        $expression = match ($kind) {
            DictionaryKind::Configuration => "json_object('name',name,'placementRefs',json(placement_refs),"
                . "'slots',json(slots),'issues',json(issues))",
            DictionaryKind::Placement => "json_object('name',name,'schema',json_object('schemaName',schema_name,"
                . "'schemaVersion',schema_version),'renderScript',json_object('fileName',render_script_file_name,"
                . "'scriptReleaseVersion',render_script_version),'rawParams',json(raw_params),"
                . "'slotBindings',json(slot_bindings),'issues',json(issues))",
            DictionaryKind::TextTemplate => "json_object('name',name,'texts',json(texts),'issues',json(issues))",
        };
        $raw = $this->db->optionalText('SELECT json_group_object(ref,' . $expression . ') FROM ' . $kind->value);
        $value = $raw === null ? null : (new JsonDecoder())->decode($raw);
        if (!$value instanceof JsonObject) {
            throw new PersistenceError('Invalid stored dictionary.');
        }
        return $value;
    }

    public function upsert(DictionaryKind $kind, string $ref, JsonObject $value): void
    {
        $reference = new DictionaryRef($ref);
        $encoder = new JsonEncoder();
        $issues = [];
        foreach (Issue::readList($value->list('issues')) as $issue) {
            $issues[] = JsonObject::of(['id' => $issue->id,'reason' => $issue->reason,'impact' => $issue->impact->value,
                'message' => $issue->message,'detectedAt' => $issue->detectedAt]);
        }
        $params = ['ref' => $ref, 'name' => $value->string('name'), 'issues' => $encoder->encode(new JsonList($issues)),
            'updated' => gmdate('c')];
        switch ($kind) {
            case DictionaryKind::Configuration:
                Configuration::fromJson($reference, $value);
                $params += ['placements' => $encoder->encode($value->list('placementRefs')),
                    'slots' => $encoder->encode($value->object('slots'))];
                $sql = 'INSERT INTO configurations(ref,name,placement_refs,slots,issues,updated_at) '
                    . 'VALUES(:ref,:name,:placements,:slots,:issues,:updated) ON CONFLICT(ref) DO UPDATE SET '
                    . 'name=excluded.name,placement_refs=excluded.placement_refs,slots=excluded.slots,'
                    . 'issues=excluded.issues,updated_at=excluded.updated_at';
                break;
            case DictionaryKind::Placement:
                $placement = Placement::fromJson($reference, $value);
                $params += ['schema' => $placement->schemaName,'schema_version' => $placement->schemaVersion,
                    'file' => $placement->renderer->fileName,'version' => $placement->renderer->version,
                    'params' => $encoder->encode($placement->rawParams),'bindings' => $encoder->encode($value->object('slotBindings'))];
                $sql = 'INSERT INTO placements(ref,name,schema_name,schema_version,render_script_file_name,'
                    . 'render_script_version,raw_params,slot_bindings,issues,updated_at) VALUES('
                    . ':ref,:name,:schema,:schema_version,:file,:version,:params,:bindings,:issues,:updated) '
                    . 'ON CONFLICT(ref) DO UPDATE SET name=excluded.name,schema_name=excluded.schema_name,'
                    . 'schema_version=excluded.schema_version,render_script_file_name=excluded.render_script_file_name,'
                    . 'render_script_version=excluded.render_script_version,raw_params=excluded.raw_params,'
                    . 'slot_bindings=excluded.slot_bindings,issues=excluded.issues,updated_at=excluded.updated_at';
                break;
            case DictionaryKind::TextTemplate:
                TextTemplate::fromJson($reference, $value);
                $params += ['texts' => $encoder->encode($value->object('texts'))];
                $sql = 'INSERT INTO text_templates(ref,name,texts,issues,updated_at) VALUES(:ref,:name,:texts,:issues,:updated) '
                    . 'ON CONFLICT(ref) DO UPDATE SET name=excluded.name,texts=excluded.texts,issues=excluded.issues,updated_at=excluded.updated_at';
                break;
        }
        $this->db->execute($sql, $params);
    }

    public function delete(DictionaryKind $kind, string $ref): void
    {
        new DictionaryRef($ref);
        $this->db->execute('DELETE FROM ' . $kind->value . ' WHERE ref=:ref', ['ref' => $ref]);
    }

    /** @return array{configurations:list<string>,placements:list<string>,templates:list<string>} */
    public function referenced(): array
    {
        return ['configurations' => $this->references('SELECT DISTINCT configuration_ref FROM content_items WHERE configuration_ref IS NOT NULL'),
            'placements' => $this->references('SELECT DISTINCT j.value FROM configurations c, json_each(c.placement_refs) j'),
            'templates' => $this->references("SELECT DISTINCT json_extract(v.value,'$.templateRef') FROM configurations c,"
                . "json_each(c.slots) s,json_each(s.value) v WHERE json_type(v.value,'$.templateRef')='text'")];
    }

    /** @return list<string> */
    private function references(string $sql): array
    {
        $result = [];
        $statement = $this->db->execute($sql);
        while (($value = $statement->fetchColumn()) !== false) {
            if (!is_string($value)) {
                throw new PersistenceError('Invalid stored reference.');
            }
            $result[] = $value;
        }
        return $result;
    }

    /** @param array{configurations:list<string>,placements:list<string>,templates:list<string>} $previous */
    public function collectDetached(array $previous): void
    {
        $now = $this->referenced();
        foreach (array_diff($previous['configurations'], $now['configurations']) as $ref) {
            $this->delete(DictionaryKind::Configuration, $ref);
        }
        $now = $this->referenced();
        foreach (array_diff($previous['placements'], $now['placements']) as $ref) {
            $this->delete(DictionaryKind::Placement, $ref);
        }
        foreach (array_diff($previous['templates'], $now['templates']) as $ref) {
            $this->delete(DictionaryKind::TextTemplate, $ref);
        }
    }
}

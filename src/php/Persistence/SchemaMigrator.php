<?php

declare(strict_types=1);

namespace VeraTag\Grav\Persistence;

use VeraTag\Grav\Model\PersistenceError;

final readonly class SchemaMigrator
{
    public function __construct(private Database $database)
    {
    }

    public function migrate(): void
    {
        $this->database->transaction(function (): void {
            $version = $this->database->integer('PRAGMA user_version');
            if ($version === 1) {
                $this->database->execute("ALTER TABLE content_items ADD COLUMN own_issues TEXT NOT NULL DEFAULT '[]' CHECK(json_valid(own_issues))");
                $this->database->execute('PRAGMA user_version=2');
                return;
            }
            if ($version === 2) {
                return;
            }
            if ($version !== 0) {
                throw new PersistenceError('Unsupported private database schema version.');
            }
            foreach ($this->initialSchema() as $statement) {
                $this->database->execute($statement);
            }
            $this->database->execute('PRAGMA user_version=2');
        });
    }

    /** @return list<string> */
    private function initialSchema(): array
    {
        return [
            <<<'SQL'
            CREATE TABLE settings (key TEXT PRIMARY KEY NOT NULL, value_json TEXT NOT NULL
            CHECK(json_valid(value_json)))
            SQL,
            <<<'SQL'
            CREATE TABLE secret_values (name TEXT PRIMARY KEY NOT NULL CHECK(name IN ('api_key','push_secret')),
            encrypted BLOB NOT NULL)
            SQL,
            <<<'SQL'
            CREATE TABLE batches (id INTEGER PRIMARY KEY AUTOINCREMENT, fetched_at TEXT NOT NULL,
            received_content_count INTEGER NOT NULL CHECK(received_content_count >= 0), payload_hash TEXT)
            SQL,
            <<<'SQL'
            CREATE TABLE content_overview (id INTEGER PRIMARY KEY AUTOINCREMENT, disclosure_fetch_id INTEGER NOT NULL
            UNIQUE REFERENCES batches(id) ON DELETE CASCADE, registered_content_count INTEGER NOT NULL,
            configured_content_count INTEGER NOT NULL, unconfigured_content_count INTEGER NOT NULL)
            SQL,
            <<<'SQL'
            CREATE TABLE pages (id INTEGER PRIMARY KEY AUTOINCREMENT, disclosure_fetch_id INTEGER NOT NULL REFERENCES
            batches(id) ON DELETE CASCADE, page_url TEXT NOT NULL UNIQUE)
            SQL,
            <<<'SQL'
            CREATE TABLE content_items (id INTEGER PRIMARY KEY AUTOINCREMENT, page_id INTEGER NOT NULL REFERENCES
            pages(id) ON DELETE CASCADE, content_id TEXT NOT NULL, content_type TEXT NOT NULL, content_html_tag TEXT
            NOT NULL, content_display TEXT NOT NULL CHECK(json_valid(content_display)), is_disclosed INTEGER NOT NULL
            CHECK(is_disclosed IN (0,1)), disclosure_type TEXT, configuration_ref TEXT, own_issues TEXT NOT NULL CHECK(json_valid(own_issues)),
            UNIQUE(page_id,content_id))
            SQL,
            <<<'SQL'
            CREATE TABLE configurations (ref TEXT PRIMARY KEY NOT NULL, name TEXT NOT NULL, placement_refs TEXT NOT
            NULL CHECK(json_valid(placement_refs)), slots TEXT NOT NULL CHECK(json_valid(slots)), issues TEXT NOT
            NULL CHECK(json_valid(issues)), updated_at TEXT NOT NULL)
            SQL,
            <<<'SQL'
            CREATE TABLE placements (ref TEXT PRIMARY KEY NOT NULL, name TEXT NOT NULL, schema_name TEXT NOT NULL,
            schema_version TEXT NOT NULL, render_script_file_name TEXT NOT NULL, render_script_version TEXT NOT NULL,
            raw_params TEXT NOT NULL CHECK(json_valid(raw_params)), slot_bindings TEXT NOT NULL
            CHECK(json_valid(slot_bindings)), issues TEXT NOT NULL CHECK(json_valid(issues)), updated_at TEXT NOT
            NULL)
            SQL,
            <<<'SQL'
            CREATE TABLE text_templates (ref TEXT PRIMARY KEY NOT NULL, name TEXT NOT NULL, texts TEXT NOT NULL
            CHECK(json_valid(texts)), issues TEXT NOT NULL CHECK(json_valid(issues)), updated_at TEXT NOT NULL)
            SQL,
            <<<'SQL'
            CREATE TABLE content_item_issues (id INTEGER PRIMARY KEY AUTOINCREMENT, content_item_id INTEGER NOT NULL
            REFERENCES content_items(id) ON DELETE CASCADE, reason TEXT NOT NULL, impact TEXT NOT NULL CHECK(impact
            IN ('action_required','action_recommended')), message TEXT NOT NULL, detected_at TEXT NOT NULL)
            SQL,
            <<<'SQL'
            CREATE TABLE render_scripts (file_name TEXT PRIMARY KEY NOT NULL, script_version TEXT NOT NULL,
            script_content TEXT NOT NULL, downloaded_at TEXT NOT NULL, sha256 TEXT NOT NULL)
            SQL,
            <<<'SQL'
            CREATE TABLE render_script_fetch_statuses (file_name TEXT PRIMARY KEY NOT NULL, required_version TEXT NOT
            NULL, ok INTEGER NOT NULL CHECK(ok IN (0,1)), http_response_code INTEGER NOT NULL, http_status_text TEXT
            NOT NULL, status_source TEXT NOT NULL, message TEXT NOT NULL, last_fetch_at TEXT NOT NULL, http_call_made
            INTEGER NOT NULL CHECK(http_call_made IN (0,1)))
            SQL,
            <<<'SQL'
            CREATE TABLE push_received_log (id INTEGER PRIMARY KEY AUTOINCREMENT, received_at TEXT NOT NULL,
            instruction TEXT NOT NULL, ref_value TEXT, applied_successfully INTEGER NOT NULL
            CHECK(applied_successfully IN (0,1)), error_message TEXT)
            SQL,
            <<<'SQL'
            CREATE INDEX idx_pages_disclosure_fetch_id ON pages(disclosure_fetch_id)
            SQL,
            <<<'SQL'
            CREATE INDEX idx_content_items_configuration_ref ON content_items(configuration_ref)
            SQL,
            <<<'SQL'
            CREATE INDEX idx_content_item_issues_content_item_id ON content_item_issues(content_item_id)
            SQL,
            <<<'SQL'
            CREATE INDEX idx_placements_render_script_file_name ON placements(render_script_file_name)
            SQL,
            <<<'SQL'
            CREATE INDEX idx_push_received_log_received_at ON push_received_log(received_at)
            SQL,
            <<<'SQL'
            CREATE INDEX idx_push_received_log_instruction ON push_received_log(instruction)
            SQL,
        ];
    }
}

<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Render;

use VeraTag\Grav\Backend\{BackendClient, BackendFailure, StatusSource};
use VeraTag\Grav\Model\{JsonDecoder, JsonList, JsonObject, PersistenceError, RendererBytes, RendererRequirement,
    SecretName, Sha256, StorageError};
use VeraTag\Grav\Persistence\SiteStorage;

final readonly class RendererService
{
    public RendererFileStore $files;

    public function __construct(private SiteStorage $storage, private BackendClient $backend)
    {
        $this->files = new RendererFileStore($storage->directory);
    }

    /** @return list<RendererRequirement> */
    public function required(): array
    {
        $statement = $this->storage->database->execute('SELECT DISTINCT render_script_file_name,render_script_version '
            . 'FROM placements ORDER BY render_script_file_name,render_script_version');
        $result = [];
        while (($row = $statement->fetch()) !== false) {
            if (
                !is_array($row) || !is_string($row['render_script_file_name'] ?? null)
                || !is_string($row['render_script_version'] ?? null)
            ) {
                throw new PersistenceError('Invalid stored renderer requirement.');
            }
            $required = new RendererRequirement($row['render_script_file_name'], $row['render_script_version']);
            if (isset($result[$required->fileName])) {
                if ($result[$required->fileName]->version !== $required->version) {
                    error_log('vera[tag]: conflicting required renderer versions for ' . $required->fileName);
                }
                continue;
            }
            $result[$required->fileName] = $required;
        }
        return array_values($result);
    }

    private function cached(string $file): ?JsonObject
    {
        $raw = $this->storage->database->optionalText("SELECT json_object('version',script_version,'hash',sha256) "
            . 'FROM render_scripts WHERE file_name=:file', ['file' => $file]);
        if ($raw === null) {
            return null;
        }
        $value = (new JsonDecoder())->decode($raw);
        if (!$value instanceof JsonObject) {
            throw new PersistenceError('Invalid stored renderer.');
        }
        return $value;
    }

    public function verifiedHash(RendererRequirement $required): ?Sha256
    {
        $cached = $this->cached($required->fileName);
        if ($cached === null || $cached->string('version') !== $required->version) {
            return null;
        }
        $hash = new Sha256($cached->string('hash'));
        return $this->files->readVerified($required, $hash) === null ? null : $hash;
    }

    public function read(RendererRequirement $required, Sha256 $hash): ?RendererBytes
    {
        $eligible = false;
        foreach ($this->required() as $candidate) {
            if ($candidate->fileName === $required->fileName && $candidate->version === $required->version) {
                $eligible = true;
                break;
            }
        }
        if (!$eligible) {
            return null;
        }
        $stored = $this->verifiedHash($required);
        return $stored !== null && hash_equals($stored->value, $hash->value) ? $this->files->readVerified($required, $hash) : null;
    }

    public function reconcileAll(): void
    {
        $db = $this->storage->database;
        $obsolete = $db->execute('SELECT file_name,script_version FROM render_scripts WHERE NOT EXISTS '
            . '(SELECT 1 FROM placements p WHERE p.render_script_file_name=render_scripts.file_name)');
        while (($row = $obsolete->fetch()) !== false) {
            if (!is_array($row) || !is_string($row['file_name'] ?? null) || !is_string($row['script_version'] ?? null)) {
                throw new PersistenceError('Invalid obsolete renderer record.');
            }
            $this->files->delete(new RendererRequirement($row['file_name'], $row['script_version']));
            $db->execute('DELETE FROM render_scripts WHERE file_name=:file', ['file' => $row['file_name']]);
        }
        $db->execute('DELETE FROM render_script_fetch_statuses WHERE NOT EXISTS '
            . '(SELECT 1 FROM placements p WHERE p.render_script_file_name=render_script_fetch_statuses.file_name)');
        foreach ($this->required() as $required) {
            $this->reconcile($required);
        }
    }

    public function reconcile(RendererRequirement $required): void
    {
        $called = false;
        $code = 0;
        $text = '';
        try {
            if ($this->verifiedHash($required) !== null) {
                $this->record($required, true, 0, '', StatusSource::Local, 'Render script is already cached.', false);
                return;
            }
            $old = $this->cached($required->fileName);
            $called = true;
            $download = $this->backend->renderer($this->storage->secrets->get(SecretName::ApiKey), $required->version);
            $bytes = $download->bytes;
            $code = $download->httpCode;
            $text = $download->httpText;
            $hash = $this->files->write($required, $bytes);
            $this->storage->database->execute('INSERT INTO render_scripts(file_name,script_version,script_content,downloaded_at,sha256) '
                . 'VALUES(:file,:version,:content,:at,:hash) ON CONFLICT(file_name) DO UPDATE SET script_version=excluded.script_version,'
                . 'script_content=excluded.script_content,downloaded_at=excluded.downloaded_at,sha256=excluded.sha256', [
                    'file' => $required->fileName,'version' => $required->version,'content' => $bytes->value,'at' => gmdate('c'),'hash' => $hash->value]);
            if ($old !== null && $old->string('version') !== $required->version) {
                $this->files->delete(new RendererRequirement($required->fileName, $old->string('version')));
            }
            $this->record($required, true, $code, $text, StatusSource::Backend, 'Render script downloaded successfully.', true);
        } catch (BackendFailure $error) {
            $this->record(
                $required,
                false,
                $error->httpCode,
                $error->httpText,
                $error->source,
                $error->getMessage(),
                $called && $error->source !== StatusSource::Local
            );
        } catch (StorageError | PersistenceError $error) {
            $this->record($required, false, $code, $text, StatusSource::Local, $error->getMessage(), $called);
        }
    }

    private function record(RendererRequirement $r, bool $ok, int $code, string $text, StatusSource $source, string $message, bool $called): void
    {
        $this->storage->database->execute('INSERT INTO render_script_fetch_statuses(file_name,required_version,ok,http_response_code,'
            . 'http_status_text,status_source,message,last_fetch_at,http_call_made) VALUES(:file,:version,:ok,:code,:text,:source,:message,:at,:called) '
            . 'ON CONFLICT(file_name) DO UPDATE SET required_version=excluded.required_version,ok=excluded.ok,http_response_code=excluded.http_response_code,'
            . 'http_status_text=excluded.http_status_text,status_source=excluded.status_source,message=excluded.message,last_fetch_at=excluded.last_fetch_at,http_call_made=excluded.http_call_made', [
                'file' => $r->fileName,'version' => $r->version,'ok' => $ok ? 1 : 0,'code' => $code,'text' => $text,'source' => $source->value,
                'message' => $message,'at' => gmdate('c'),'called' => $called ? 1 : 0]);
    }

    public function status(): JsonObject
    {
        $statuses = [];
        $allOk = true;
        foreach ($this->required() as $required) {
            $cached = $this->cached($required->fileName);
            $raw = $this->storage->database->optionalText("SELECT json_object('ok',json(CASE ok WHEN 1 THEN 'true' ELSE 'false' END),"
                . "'message',message,'at',last_fetch_at) FROM render_script_fetch_statuses WHERE file_name=:file", ['file' => $required->fileName]);
            $fetch = $raw === null ? null : (new JsonDecoder())->decode($raw);
            if ($fetch !== null && !$fetch instanceof JsonObject) {
                throw new PersistenceError('Invalid renderer fetch status.');
            }
            $ok = $this->verifiedHash($required) !== null && ($fetch === null || $fetch->boolean('ok'));
            $allOk = $allOk && $ok;
            $statuses[] = JsonObject::of(['fileName' => $required->fileName,'requiredVersion' => $required->version,
                'cachedVersion' => $cached?->string('version'),'lastFetchOk' => $ok,
                'lastFetchErrorMessage' => $fetch !== null && !$fetch->boolean('ok') ? $fetch->string('message') : null,
                'lastFetchAt' => $fetch?->string('at')]);
        }
        return JsonObject::of(['ok' => $allOk,'message' => $statuses === [] ? 'No render scripts are currently required.' :
            ($allOk ? 'All required render scripts are cached.' : 'One or more required render scripts are missing or stale.'),
            'statuses' => new JsonList($statuses)]);
    }
}

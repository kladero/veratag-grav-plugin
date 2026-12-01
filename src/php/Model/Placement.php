<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class Placement
{
    /**
     * @param array<string,string> $slotBindings
     * @param list<Issue> $issues
     */
    public function __construct(
        public DictionaryRef $ref,
        public string $name,
        public string $schemaName,
        public string $schemaVersion,
        public RendererRequirement $renderer,
        public JsonObject|JsonList|string|int|float|bool|null $rawParams,
        public array $slotBindings,
        public array $issues,
    ) {
    }

    public static function fromJson(DictionaryRef $ref, JsonObject $value): self
    {
        $schema = $value->object('schema');
        $script = $value->object('renderScript');
        $bindings = [];
        foreach ($value->object('slotBindings')->members as $binding) {
            if (
                trim($binding->name) === '' || is_numeric($binding->name) || !is_string($binding->value)
                || trim($binding->value) === ''
            ) {
                throw new DecodeError('Invalid slot binding.');
            }
            $bindings[$binding->name] = $binding->value;
        }
        return new self(
            $ref,
            $value->string('name'),
            $schema->string('schemaName'),
            $schema->string('schemaVersion'),
            new RendererRequirement($script->string('fileName'), $script->string('scriptReleaseVersion')),
            $value->get('rawParams'),
            $bindings,
            Issue::readList($value->list('issues'))
        );
    }
}

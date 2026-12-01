<?php

declare(strict_types=1);

namespace VeraTag\Grav\Features\Serving;

use VeraTag\Grav\Model\{Configuration, ContentItem, JsonList, JsonObject, LanguageSettings, PullSnapshot, TextTemplate};

final readonly class DisclosureResolver
{
    public function __construct(
        private PageMatcher $matcher = new PageMatcher(),
        private LanguageSelector $languages = new LanguageSelector(),
        private ParameterBinder $binder = new ParameterBinder()
    ) {
    }

    public function resolve(PullSnapshot $snapshot, PageContext $page, LanguageSettings $settings): ?PageDisclosure
    {
        $configurations = [];
        $placements = [];
        $templates = [];
        foreach ($snapshot->configurations as $configuration) {
            $configurations[$configuration->ref->value] = $configuration;
        }
        foreach ($snapshot->placements as $placement) {
            $placements[$placement->ref->value] = $placement;
        }
        foreach ($snapshot->textTemplates as $template) {
            $templates[$template->ref->value] = $template;
        }
        $records = [];
        $renderers = [];
        $preferred = $this->languages->candidates($page, $settings);
        foreach ($snapshot->pages as $entry) {
            if (!$this->matcher->matches($page, $entry->pageUrl->value)) {
                continue;
            }
            foreach ($entry->content as $item) {
                if (
                    $item->shouldBeDisclosed !== true || $item->configurationRef === null
                    || $item->disclosureType === null || trim($item->disclosureType) === ''
                    || trim($item->contentType) === '' || trim($item->contentHtmlTag) === ''
                ) {
                    continue;
                }
                $configuration = $configurations[$item->configurationRef->value] ?? null;
                if ($configuration === null) {
                    continue;
                }
                $byLanguage = $this->slots($configuration, $templates);
                $available = [];
                foreach ($byLanguage as $language => $slots) {
                    if ($this->complete($slots)) {
                        $available[] = $language;
                    }
                }
                $language = $this->languages->select($available, $preferred, $settings->fallback->value);
                if ($language === null) {
                    continue;
                }
                $slots = $byLanguage[$language];
                $resolved = [];
                foreach ($configuration->placementRefs as $reference) {
                    $placement = $placements[$reference->value] ?? null;
                    if (
                        $placement === null || trim($placement->name) === '' || trim($placement->schemaName) === ''
                        || trim($placement->schemaVersion) === ''
                    ) {
                        continue;
                    }
                    $params = $this->binder->resolve($placement, $slots);
                    if ($params === null) {
                        continue;
                    }
                    $resolved[] = JsonObject::of(['placementName' => $placement->name,
                        'placementConfigSchema' => JsonObject::of(['schemaName' => $placement->schemaName,
                            'schemaVersion' => $placement->schemaVersion]), 'params' => $params]);
                    $renderers[] = $placement->renderer;
                }
                if ($resolved === []) {
                    continue;
                }
                $records[] = JsonObject::of(['contentIdentification' => JsonObject::of([
                    'contentId' => $item->id->value, 'contentType' => $item->contentType,
                    'contentHtmlTag' => $item->contentHtmlTag]), 'disclosure' => JsonObject::of([
                    'type' => $item->disclosureType, 'disclosureInformation' => JsonObject::of([
                        'disclosureAcronym' => trim($slots['disclosure_acronym']),
                        'disclosureLabel' => trim($slots['disclosure_label']),
                        'disclosureGeneralMessage' => trim($slots['disclosure_message']),
                        'disclosureLanguage' => $language]), 'disclosurePlacements' => new JsonList($resolved)])]);
            }
        }
        return $records === [] ? null : new PageDisclosure(JsonObject::of(['site' => $page->site,
            'page' => $page->url, 'contentRecords' => new JsonList($records)]), $renderers);
    }

    /**
     * @param array<string,TextTemplate> $templates
     * @return array<string,array<string,string>>
     */
    private function slots(Configuration $configuration, array $templates): array
    {
        $resolved = [];
        foreach ($configuration->slots as $slot => $translations) {
            foreach ($translations as $language => $source) {
                $text = $source->custom;
                if ($source->templateRef !== null) {
                    $template = $templates[$source->templateRef->value] ?? null;
                    $text = $template === null ? null : ($template->texts[$language] ?? null);
                }
                if ($text !== null && trim($text) !== '') {
                    $resolved[$language][$slot] = $text;
                }
            }
        }
        return $resolved;
    }

    /** @param array<string,string> $slots */
    private function complete(array $slots): bool
    {
        foreach (['disclosure_acronym', 'disclosure_label', 'disclosure_message'] as $required) {
            if (!isset($slots[$required]) || trim($slots[$required]) === '') {
                return false;
            }
        }
        return true;
    }
}

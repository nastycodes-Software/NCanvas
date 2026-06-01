<?php

declare(strict_types=1);

namespace NCanvas\Engine\Support;

use NCanvas\Framework\I18n\CatalogTranslator;

/**
 * Says the Web module's server-declared catalogues in the request's language.
 *
 * The element catalogue and the form catalogue are declared in English, in
 * code, and read by the builders. This is the one place that knows which
 * fields of each shape are copy and under which keys the module's language
 * files carry them:
 *
 *   web.elements.<tag>.label            the palette name of an element
 *   web.elements.<tag>.text             the text a new element starts with
 *   web.elements.<tag>.title            its default `title` attribute
 *   web.elements.<tag>.child_<n>        the text of a default child
 *   web.elements.element.label          the "HTML Element" definition itself
 *   web.forms.catalog.field_type.<type> a field type's name
 *   web.forms.catalog.action.<type>.label | .description
 *
 * Wired at the HTTP boundary, so the catalogues themselves — and every test
 * that reads them — never see a locale.
 *
 * i18n-uses: web.elements.* web.forms.catalog.field_type.* web.forms.catalog.action.*
 */
final class WebCatalogLocalizer
{
    public function __construct(private readonly CatalogTranslator $texts)
    {
    }

    /**
     * @param list<array<string, mixed>> $components The ComponentRegistry::catalog() shape
     * @return list<array<string, mixed>>
     */
    public function documentCatalog(array $components): array
    {
        foreach ($components as $i => $component) {
            $type = CatalogTranslator::segment((string) ($component['type'] ?? ''));
            $component = $this->texts->entry($component, 'web.elements.' . $type, ['label']);

            if (isset($component['element_catalog']) && is_array($component['element_catalog'])) {
                foreach ($component['element_catalog'] as $j => $element) {
                    if (is_array($element)) {
                        $component['element_catalog'][$j] = $this->element($element);
                    }
                }
            }

            $components[$i] = $component;
        }

        return $components;
    }

    /**
     * @param array<string, mixed> $catalog The WebFormService::catalog() shape
     * @return array<string, mixed>
     */
    public function formCatalog(array $catalog): array
    {
        if (isset($catalog['field_types']) && is_array($catalog['field_types'])) {
            foreach ($catalog['field_types'] as $i => $fieldType) {
                if (is_array($fieldType) && isset($fieldType['type'], $fieldType['label'])) {
                    $catalog['field_types'][$i]['label'] = $this->texts->text(
                        'web.forms.catalog.field_type.' . CatalogTranslator::segment((string) $fieldType['type']),
                        (string) $fieldType['label'],
                    );
                }
            }
        }

        if (isset($catalog['action_types']) && is_array($catalog['action_types'])) {
            foreach ($catalog['action_types'] as $i => $action) {
                if (is_array($action) && isset($action['type'])) {
                    $catalog['action_types'][$i] = $this->texts->entry(
                        $action,
                        'web.forms.catalog.action.' . CatalogTranslator::segment((string) $action['type']),
                        ['label', 'description'],
                    );
                }
            }
        }

        return $catalog;
    }

    /**
     * @param array<string, mixed> $element
     * @return array<string, mixed>
     */
    private function element(array $element): array
    {
        $prefix = 'web.elements.' . CatalogTranslator::segment((string) ($element['tag'] ?? ''));
        $element = $this->texts->entry($element, $prefix, ['label']);

        if (isset($element['default_props']) && is_array($element['default_props'])) {
            $props = $element['default_props'];
            if (isset($props['text']) && is_string($props['text']) && $props['text'] !== '') {
                $props['text'] = $this->texts->text($prefix . '.text', $props['text']);
            }
            if (isset($props['attributes']['title']) && is_string($props['attributes']['title']) && $props['attributes']['title'] !== '') {
                $props['attributes']['title'] = $this->texts->text($prefix . '.title', $props['attributes']['title']);
            }
            $element['default_props'] = $props;
        }

        if (isset($element['default_children']) && is_array($element['default_children'])) {
            foreach ($element['default_children'] as $n => $child) {
                if (is_array($child) && isset($child['text']) && is_string($child['text']) && $child['text'] !== '') {
                    $element['default_children'][$n]['text'] = $this->texts->text($prefix . '.child_' . $n, $child['text']);
                }
            }
        }

        return $element;
    }
}

<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

/**
 * Renders a managed form as semantic, theme-aware HTML.
 *
 * Every control carries the same `nc-html-<tag>` class the document renderer
 * emits for authored elements, so a theme rule targeting `input`, `label`,
 * `select` or `button` styles managed forms without a single form-specific
 * style rule. Structural parts additionally carry `data-part`, which the theme
 * selector model already understands, so a theme can reach "the error text of a
 * form field" without the form owning any styling of its own.
 *
 * All text is escaped, all attribute values are escaped, and the client schema
 * is emitted as JSON in a non-executable <script type="application/json"> block.
 */
final class FormRenderer
{
    /** Language of the page the form is on. */
    private ?string $locale = null;

    /**
     * Tailwind classes for a form part, from the shared
     * resources/tailwind/forms.json map.
     *
     * Forms have no stylesheet of their own: presentation comes from the same
     * theme tokens and utilities as the rest of the page, and the `nc-form-*`
     * names remain purely as behavioural and theming hooks.
     */
    private static function p(string $part): string
    {
        return \NCanvas\Engine\Tailwind\FormClasses::get($part);
    }

    /** Column span for a field width, on the shared six-column field grid. */
    private static function fieldWidthClasses(string $width): string
    {
        return match ($width) {
            'half' => self::p('fieldHalf'),
            'third' => self::p('fieldThird'),
            'two-thirds', 'two_thirds' => self::p('fieldTwoThirds'),
            default => '',
        };
    }

    /**
     * @param array<string, mixed> $context {
     *   endpoint: string public submission endpoint
     *   preview: bool render without a live token and with submission disabled
     *   page_id: ?string source context recorded with the submission
     *   website_id: ?string
     *   node_classes: string extra classes from the document node
     *   node_attributes: string pre-rendered editor attributes
     * }
     */
    public function render(RenderableForm $form, array $context = []): string
    {
        $this->locale = $context['locale'] ?? null;
        $preview = (bool) ($context['preview'] ?? false);
        $endpoint = (string) ($context['endpoint'] ?? rest_url('ncanvas/v1/public/forms/' . $form->id . '/submissions'));
        $nodeClasses = trim((string) ($context['node_classes'] ?? ''));
        $nodeAttributes = (string) ($context['node_attributes'] ?? '');

        $classes = trim('nc nc-form nc-html-form ' . self::p('form') . ' ' . $nodeClasses);

        $html = '<form class="' . $this->escape($classes) . '"'
            . ' data-nc-form="' . $this->escape($form->id) . '"'
            . ' data-nc-endpoint="' . $this->escape($endpoint) . '"'
            . ($form->settings->challengeEnabled() && !$preview ? ' data-nc-challenge="' . $this->escape((string) preg_replace('~/submissions(?=[?&]|$)~', '/ticket', $endpoint)) . '"' : '')
            . ' data-nc-multistep="' . ($form->schema->isMultiStep() ? '1' : '0') . '"'
            . ($form->settings->conversational() ? ' data-nc-presentation="conversation"' : '')
            . ($preview ? ' data-nc-preview="1"' : '')
            . ' method="post" novalidate'
            . ' aria-describedby="' . $this->escape($this->domId($form, 'status')) . '"'
            . $nodeAttributes . '>';

        // The form names itself in the payload as well as in the URL, so an
        // endpoint that has no id in its path — the standalone one a deployed
        // site posts to — can still tell which form this is.
        $html .= '<input type="hidden" name="_form" value="' . $this->escape($form->id) . '">';
        $html .= '<input type="hidden" name="_started_at" value="' . time() . '" data-nc-started>';
        if (is_string($context['page_id'] ?? null) && $context['page_id'] !== '') {
            $html .= '<input type="hidden" name="_page" value="' . $this->escape((string) $context['page_id']) . '">';
        }
        if (is_string($context['website_id'] ?? null) && $context['website_id'] !== '') {
            $html .= '<input type="hidden" name="_website" value="' . $this->escape((string) $context['website_id']) . '">';
        }
        if ($form->settings->honeypotEnabled()) {
            $html .= $this->honeypot($form);
        }

        $html .= $this->errorSummary($form);
        $html .= $this->indicator($form);

        foreach ($form->schema->steps as $index => $step) {
            $html .= $this->renderStep($form, $step, $index);
        }

        $html .= $this->actions($form);
        $html .= $this->successRegion($form);
        $html .= $this->clientSchema($form, $endpoint);

        return $html . '</form>';
    }

    // ── Structure ──────────────────────────────────────────────

    private function renderStep(RenderableForm $form, FormStep $step, int $index): string
    {
        $conversation = $form->settings->conversational();
        $hidden = $index > 0 ? ' hidden' : '';
        $html = '<fieldset class="nc nc-form-step nc-html-fieldset ' . self::p('step') . ($conversation ? ' ' . self::p('stepEnter') : '') . '"'
            . ' data-part="step"'
            . ' data-nc-step="' . $this->escape($step->id) . '"'
            . ' data-nc-step-index="' . $index . '"'
            . $hidden . '>';

        if ($form->schema->isMultiStep() || $step->description !== null) {
            // In a conversation the step title is the question itself.
            $html .= '<legend class="nc nc-form-step-title nc-html-legend ' . ($conversation ? self::p('stepQuestion') : self::p('stepTitle')) . '" data-part="step-title"'
                . $this->templateAttribute($step->title) . '>' . $this->escape(self::fillTemplate($step->title)) . '</legend>';
        }
        if ($step->description !== null) {
            $html .= '<p class="nc nc-form-step-description nc-html-p ' . self::p('stepDescription') . '" data-part="step-description"'
                . $this->templateAttribute($step->description) . '>' . $this->escape(self::fillTemplate($step->description)) . '</p>';
        }
        if ($step->review) {
            // Filled by the runtime with the answers given on the way here.
            $html .= '<div class="nc nc-form-review ' . self::p('review') . '" data-part="review" data-nc-review hidden></div>'
                . '<template data-nc-review-row><button type="button" class="nc nc-form-review-item ' . self::p('reviewItem') . '" data-part="review-item">'
                . '<span class="nc ' . self::p('reviewTerm') . '" data-part="review-term" data-nc-review-term></span>'
                . '<span class="nc ' . self::p('reviewValue') . '" data-part="review-value" data-nc-review-value></span>'
                . '<span class="nc ' . self::p('reviewEdit') . '" data-part="review-edit" data-nc-review-edit aria-hidden="true"></span>'
                . '</button></template>';
        }

        // A question asked alone needs no second, smaller label above its
        // answer: the label stays for screen readers and for the record.
        $visibleFields = array_filter($step->fields, static fn (FormField $field): bool => !$field->type->isHidden());
        $labelHidden = $conversation && count($visibleFields) === 1;

        $html .= '<div class="nc nc-form-fields ' . self::p('fields') . '" data-part="fields">';
        foreach ($step->fields as $field) {
            $html .= $this->renderField($form, $field, $labelHidden);
        }

        return $html . '</div></fieldset>';
    }

    private function renderField(RenderableForm $form, FormField $field, bool $labelHidden = false): string
    {
        if ($field->type->isHidden()) {
            return '<input type="hidden" name="' . $this->escape($field->key) . '"'
                . ' value="' . $this->escape((string) ($field->default ?? '')) . '"'
                . ' data-nc-field="' . $this->escape($field->key) . '"'
                . ' data-nc-hidden-source="' . $this->escape((string) ($field->layout['source'] ?? 'static')) . '"'
                . ' data-nc-hidden-key="' . $this->escape((string) ($field->layout['source_key'] ?? '')) . '">';
        }

        $width = (string) ($field->layout['width'] ?? 'full');
        $controlId = $this->domId($form, 'f-' . $field->key);
        $helpId = $controlId . '-help';
        $errorId = $controlId . '-error';
        $describedBy = trim(($field->description !== null ? $helpId . ' ' : '') . $errorId);
        $conditional = $field->visibleWhen->isEmpty() ? '' : ' data-nc-conditional="1" hidden';

        $html = '<div class="nc nc-form-field nc-form-field--' . $this->token($field->type->value) . ' nc-form-field--' . $this->token($width) . ' ' . self::p('field') . ' ' . self::fieldWidthClasses($width) . '"'
            . ' data-part="field"'
            . ' data-nc-field-wrapper="' . $this->escape($field->key) . '"'
            . $conditional . '>';

        $isGroup = in_array($field->type, [FieldType::Radio, FieldType::CheckboxGroup], true);
        $labelClasses = self::p('label') . ($labelHidden ? ' ' . self::p('labelHidden') : '');
        if ($isGroup) {
            $html .= '<fieldset class="nc nc-form-group nc-html-fieldset ' . self::p('group') . '" data-part="group"'
                . ' aria-describedby="' . $this->escape($describedBy) . '">'
                . '<legend class="nc nc-form-label nc-html-legend ' . $labelClasses . '" data-part="label">'
                . $this->escape($field->label) . $this->requiredMark($field) . '</legend>';
            $html .= $this->help($field, $helpId);
            $html .= $this->renderOptionGroup($form, $field, $controlId);
            $html .= '</fieldset>';
        } elseif ($field->type === FieldType::Checkbox) {
            $html .= '<div class="nc nc-form-checkbox ' . self::p('checkbox') . '" data-part="control">'
                . self::toggle($this->control($form, $field, $controlId, $describedBy), false)
                . '<label class="nc nc-form-label nc-html-label ' . self::p('label') . ' ' . self::p('checkboxLabel') . '" data-part="label" for="' . $this->escape($controlId) . '">'
                . $this->escape($field->label) . $this->requiredMark($field) . '</label></div>';
            $html .= $this->help($field, $helpId);
        } else {
            $html .= '<label class="nc nc-form-label nc-html-label ' . $labelClasses . '" data-part="label" for="' . $this->escape($controlId) . '">'
                . $this->escape($field->label) . $this->requiredMark($field) . '</label>';
            // In a conversation the hint sits under its input, so two inputs
            // side by side stay level whether or not one of them has a hint.
            $conversation = $form->settings->conversational();
            $html .= $conversation ? '' : $this->help($field, $helpId);
            $html .= $this->control($form, $field, $controlId, $describedBy);
            $html .= $conversation ? $this->help($field, $helpId) : '';
        }

        $html .= '<p class="nc nc-form-error nc-html-p ' . self::p('error') . '" data-part="error" id="' . $this->escape($errorId) . '"'
            . ' data-nc-error-for="' . $this->escape($field->key) . '" role="alert" hidden></p>';

        return $html . '</div>';
    }

    private function help(FormField $field, string $helpId): string
    {
        if ($field->description === null) {
            return '';
        }

        return '<p class="nc nc-form-help nc-html-p ' . self::p('help') . '" data-part="help" id="' . $this->escape($helpId) . '">'
            . $this->escape($field->description) . '</p>';
    }

    private function requiredMark(FormField $field): string
    {
        if (!$field->required || !$field->requiredWhen->isEmpty()) {
            return '';
        }

        return '<span class="nc nc-form-required ' . self::p('required') . '" data-part="required" aria-hidden="true">*</span>';
    }

    private function control(RenderableForm $form, FormField $field, string $controlId, string $describedBy): string
    {
        $common = ' id="' . $this->escape($controlId) . '"'
            // `[]` is what makes a browser send more than one value under one
            // name — and what makes PHP present them as an array. A file field
            // that accepts several files needs it as much as a multi-select
            // does; without it the second file a visitor picks is simply lost.
            . ' name="' . $this->escape($field->key) . ($this->submitsMany($field) ? '[]' : '') . '"'
            . ' data-nc-field="' . $this->escape($field->key) . '"'
            . ' aria-describedby="' . $this->escape($describedBy) . '"';

        $ariaLabel = $field->accessibility['aria_label'] ?? null;
        if (is_string($ariaLabel) && $ariaLabel !== '') {
            $common .= ' aria-label="' . $this->escape($ariaLabel) . '"';
        }
        $autocomplete = $field->accessibility['autocomplete'] ?? null;
        if (is_string($autocomplete) && $autocomplete !== '') {
            $common .= ' autocomplete="' . $this->escape($autocomplete) . '"';
        }
        if ($field->required && $field->requiredWhen->isEmpty()) {
            $common .= ' required aria-required="true"';
        }

        return match ($field->type) {
            FieldType::Textarea => '<textarea class="nc nc-form-control nc-html-textarea ' . self::p('control') . ' ' . self::p('textarea') . '" data-part="control"'
                . $common
                . ' rows="' . (int) ($field->layout['rows'] ?? 4) . '"'
                . $this->placeholder($field)
                . $this->lengthAttributes($field)
                . '>' . $this->escape((string) ($field->default ?? '')) . '</textarea>',
            FieldType::Select => $this->renderSelect($field, $common),
            default => '<input class="nc nc-form-control nc-html-input ' . ($field->type === FieldType::Checkbox ? self::p('toggleControl') . '" data-part="toggle-control"' : self::p('control') . '" data-part="control"')
                . ' type="' . $this->escape((string) $field->type->inputType()) . '"'
                . $common
                . $this->placeholder($field)
                . $this->lengthAttributes($field)
                . $this->rangeAttributes($field)
                . $this->fileAttributes($field)
                . $this->valueAttribute($field)
                . '>',
        };
    }

    /**
     * A single select draws its own chevron: the browser's arrow sits against
     * the edge, in a weight and colour no theme can reach. The control drops
     * its native appearance and keeps room for the icon, which ignores the
     * pointer so a click on it still opens the list. A multiple select is a
     * list box and keeps its native look.
     */
    private function renderSelect(FormField $field, string $common): string
    {
        $multiple = (bool) ($field->layout['multiple'] ?? false);
        $html = '<select class="nc nc-form-control nc-html-select ' . self::p('control') . ($multiple ? '' : ' ' . self::p('select')) . '" data-part="control"' . $common . ($multiple ? ' multiple' : '') . '>';
        if (!$multiple) {
            $placeholder = $field->placeholder ?? \NCanvas\t('web.forms.select_option', locale: $this->locale);
            $html .= '<option class="nc-html-option" value="">' . $this->escape($placeholder) . '</option>';
        }
        $defaults = is_array($field->default) ? $field->default : ($field->default === null ? [] : [(string) $field->default]);
        foreach ($field->options as $option) {
            $selected = in_array($option['value'], $defaults, true) ? ' selected' : '';
            $html .= '<option class="nc-html-option" value="' . $this->escape($option['value']) . '"' . $selected . '>'
                . $this->escape($option['label']) . '</option>';
        }
        $html .= '</select>';
        if ($multiple) {
            return $html;
        }

        return '<div class="nc nc-form-select ' . self::p('selectWrap') . '" data-part="select">' . $html
            . '<svg class="nc nc-form-select-icon nc-html-svg ' . self::p('selectIcon') . '" data-part="select-icon" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">'
            . '<path d="M4 6.25 8 10.25 12 6.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></div>';
    }

    /**
     * A checkbox or radio drawn by the theme instead of the browser: the input
     * keeps its native behaviour (focus, keyboard, form value, validation) with
     * the appearance removed, and a mark on top shows its checked state. Both
     * share one grid cell, so the mark is exactly centred on the box. The input
     * is `data-part="toggle-control"`, not `control`: a theme rule written for
     * text fields (padding, height, background) must not reach a 20 px box.
     */
    private static function toggle(string $input, bool $radio): string
    {
        $mark = $radio
            ? '<circle cx="8" cy="8" r="3.25" fill="currentColor"/>'
            : '<path d="M3.75 8.25 6.75 11.25 12.25 5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>';

        return '<span class="nc nc-form-toggle nc-html-span ' . self::p('toggle') . '" data-part="toggle">' . $input
            . '<svg class="nc nc-form-toggle-mark nc-html-svg ' . self::p('toggleMark') . '" data-part="toggle-mark" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">' . $mark . '</svg></span>';
    }

    private function renderOptionGroup(RenderableForm $form, FormField $field, string $controlId): string
    {
        $isCheckbox = $field->type === FieldType::CheckboxGroup;
        $defaults = is_array($field->default) ? $field->default : ($field->default === null ? [] : [(string) $field->default]);
        if ($form->settings->conversational()) {
            return $this->renderChoices($field, $controlId, $isCheckbox, $defaults);
        }
        $direction = (string) ($field->layout['direction'] ?? 'vertical');
        $html = '<div class="nc nc-form-options nc-form-options--' . $this->token($direction) . ' ' . self::p('options') . ($direction === 'horizontal' ? ' ' . self::p('optionsHorizontal') : '') . '" data-part="options">';

        foreach ($field->options as $index => $option) {
            $optionId = $controlId . '-' . $index;
            $checked = in_array($option['value'], $defaults, true) ? ' checked' : '';
            $html .= '<div class="nc nc-form-option ' . self::p('option') . '" data-part="option">'
                . self::toggle('<input class="nc nc-form-control nc-html-input ' . self::p('toggleControl') . ($isCheckbox ? '' : ' ' . self::p('toggleControlRadio')) . '" data-part="toggle-control"'
                . ' type="' . ($isCheckbox ? 'checkbox' : 'radio') . '"'
                . ' id="' . $this->escape($optionId) . '"'
                . ' name="' . $this->escape($field->key) . ($isCheckbox ? '[]' : '') . '"'
                . ' value="' . $this->escape($option['value']) . '"'
                . ' data-nc-field="' . $this->escape($field->key) . '"'
                . $checked . '>', !$isCheckbox)
                . '<label class="nc nc-form-option-label nc-html-label ' . self::p('optionLabel') . '" data-part="option-label" for="' . $this->escape($optionId) . '">'
                . $this->escape($option['label']) . '</label></div>';
        }

        return $html . '</div>';
    }

    /**
     * Options as cards, for a conversation: the whole card is the label, so it
     * is one large target, and the input inside it keeps every native
     * behaviour — arrow keys within a group, Space to pick, the form value.
     *
     * @param list<string> $defaults
     */
    private function renderChoices(FormField $field, string $controlId, bool $isCheckbox, array $defaults): string
    {
        $html = '<div class="nc nc-form-choices ' . self::p('choices') . '" data-part="choices">';
        foreach ($field->options as $index => $option) {
            $optionId = $controlId . '-' . $index;
            $checked = in_array($option['value'], $defaults, true) ? ' checked' : '';
            $hint = (string) ($option['description'] ?? '');
            $html .= '<label class="nc nc-form-choice nc-html-label ' . self::p('choice') . '" data-part="choice" for="' . $this->escape($optionId) . '">'
                . self::toggle('<input class="nc nc-form-control nc-html-input ' . self::p('toggleControl') . ($isCheckbox ? '' : ' ' . self::p('toggleControlRadio')) . '" data-part="toggle-control"'
                . ' type="' . ($isCheckbox ? 'checkbox' : 'radio') . '"'
                . ' id="' . $this->escape($optionId) . '"'
                . ' name="' . $this->escape($field->key) . ($isCheckbox ? '[]' : '') . '"'
                . ' value="' . $this->escape($option['value']) . '"'
                . ' data-nc-field="' . $this->escape($field->key) . '"'
                . $checked . '>', !$isCheckbox)
                . '<span class="nc nc-form-choice-text ' . self::p('choiceText') . '" data-part="choice-text">'
                . '<span class="nc nc-form-choice-label ' . self::p('choiceLabel') . '" data-part="choice-label">' . $this->escape($option['label']) . '</span>'
                . ($hint !== '' ? '<span class="nc nc-form-choice-hint ' . self::p('choiceHint') . '" data-part="choice-hint">' . $this->escape($hint) . '</span>' : '')
                . '</span></label>';
        }

        return $html . '</div>';
    }

    /**
     * A field nobody can see, that only something reading the markup fills in.
     *
     * `aria-hidden` and `tabindex="-1"` keep it away from screen readers and
     * from the tab order, so it costs a visitor using assistive technology
     * exactly nothing — which is the reason this, and not a puzzle, is the
     * first line of defence.
     *
     * The `data-nc-hp` marker is what lets the export rename the field to
     * something only that deployment knows: a trap with the same name on every
     * site is a trap every bot already skips.
     */
    private function honeypot(RenderableForm $form): string
    {
        $id = $this->domId($form, 'hp');

        return '<div class="nc nc-form-hp ' . self::p('honeypot') . '" aria-hidden="true">'
            . '<label for="' . $this->escape($id) . '">Leave this field empty</label>'
            . '<input id="' . $this->escape($id) . '" type="text" name="_honeypot" value="" tabindex="-1" autocomplete="off" data-nc-hp>'
            . '</div>';
    }

    private function indicator(RenderableForm $form): string
    {
        $mode = (string) $form->settings->steps['indicator'];
        if (!$form->schema->isMultiStep() || $mode === 'none') {
            return '';
        }
        $total = count($form->schema->steps);
        if ($form->settings->conversational()) {
            // A count and a bar. With branching the number of questions depends
            // on the answers, so the runtime recounts the path as it changes.
            return '<div class="nc nc-form-progress nc-form-progress--conversation" data-part="indicator" data-nc-indicator="' . $this->escape($mode) . '" data-nc-total="' . $total . '">'
                . ($mode === 'progress' ? '' : '<p class="nc nc-html-p ' . self::p('progressLabel') . '" data-part="indicator-label" data-nc-indicator-label aria-live="polite"><span data-nc-step-current>1</span> / <span data-nc-step-total>' . $total . '</span></p>')
                . '<div class="nc ' . self::p('progressTrack') . '" data-part="indicator-track" aria-hidden="true">'
                . '<div class="nc ' . self::p('progressFill') . '" data-part="indicator-fill" data-nc-indicator-fill></div></div>'
                . '</div>';
        }
        $html = '<div class="nc nc-form-progress nc-form-progress--' . $this->token($mode) . '" data-part="indicator" data-nc-indicator="' . $this->escape($mode) . '" data-nc-total="' . $total . '">';

        if ($mode === 'counter') {
            $html .= '<p class="nc nc-html-p" data-part="indicator-label" data-nc-indicator-label>Step <span data-nc-step-current>1</span> of <span data-nc-step-total>' . $total . '</span></p>';
        } elseif ($mode === 'progress') {
            $html .= '<progress class="nc nc-html-progress" data-part="indicator-bar" data-nc-indicator-bar value="1" max="' . $total . '"></progress>';
        } else {
            $html .= '<ol class="nc nc-form-progress-list nc-html-ol ' . self::p('progressList') . '" data-part="indicator-list">';
            foreach ($form->schema->steps as $index => $step) {
                $html .= '<li class="nc nc-html-li ' . self::p('progressItem') . '" data-part="indicator-item" data-nc-indicator-step="' . $this->escape($step->id) . '"'
                    . ($index === 0 ? ' aria-current="step"' : '') . '>' . $this->escape($step->title) . '</li>';
            }
            $html .= '</ol>';
        }

        return $html . '</div>';
    }

    private function errorSummary(RenderableForm $form): string
    {
        return '<div class="nc nc-form-status nc-html-p ' . self::p('status') . '" data-part="status" id="' . $this->escape($this->domId($form, 'status')) . '"'
            . ' data-nc-status role="status" aria-live="polite" hidden></div>';
    }

    private function actions(RenderableForm $form): string
    {
        $steps = $form->settings->steps;
        $multi = $form->schema->isMultiStep();
        $html = '<div class="nc nc-form-actions ' . self::p('actions') . '" data-part="actions">';

        if ($multi && (bool) $steps['allow_back']) {
            $html .= '<button type="button" class="nc nc-form-button nc-form-button--back nc-html-button ' . self::p('buttonBack') . '" data-part="back" data-nc-back hidden>'
                . $this->escape((string) $steps['back_label']) . '</button>';
        }
        if ($multi) {
            $html .= '<button type="button" class="nc nc-form-button nc-form-button--next nc-html-button ' . self::p('button') . '" data-part="next" data-nc-next>'
                . $this->escape((string) $steps['next_label']) . '</button>';
        }
        if ($form->settings->conversational()) {
            // "or press Enter", worded by the runtime in the page's language.
            $html .= '<span class="nc nc-form-key-hint ' . self::p('keyHint') . '" data-part="key-hint" data-nc-key-hint aria-hidden="true" hidden></span>';
        }
        $html .= '<button type="submit" class="nc nc-form-button nc-form-button--submit nc-html-button ' . self::p('button') . '" data-part="submit" data-nc-submit'
            . ' data-nc-submit-label="' . $this->escape($form->settings->submitLabel) . '"'
            . ' data-nc-processing-label="' . $this->escape($form->settings->processingLabel) . '"'
            . ($multi ? ' hidden' : '') . '>'
            . $this->escape($form->settings->submitLabel) . '</button>';

        return $html . '</div>';
    }

    private function successRegion(RenderableForm $form): string
    {
        $success = $form->settings->success;
        $heading = is_string($success['heading'] ?? null) && $success['heading'] !== ''
            ? '<h2 class="nc nc-form-success-heading nc-html-h2 ' . self::p('successHeading') . '" data-part="success-heading" data-nc-success-heading'
                . $this->templateAttribute((string) $success['heading']) . '>' . $this->escape(self::fillTemplate((string) $success['heading'])) . '</h2>'
            : '';

        return '<div class="nc nc-form-success ' . self::p('success') . '" data-part="success" data-nc-success role="status" hidden>'
            . $heading
            . '<p class="nc nc-html-p" data-part="success-message" data-nc-success-message' . $this->templateAttribute((string) $success['message']) . '>'
            . $this->escape(self::fillTemplate((string) $success['message'])) . '</p>'
            . '</div>';
    }

    /** The declarative model the browser runtime needs: never code, always data. */
    private function clientSchema(RenderableForm $form, string $endpoint): string
    {
        $model = [
            'form_id' => $form->id,
            'endpoint' => $endpoint,
            'multi_step' => $form->schema->isMultiStep(),
            'submit_label' => $form->settings->submitLabel,
            'processing_label' => $form->settings->processingLabel,
            'success' => $form->settings->success,
            'steps_ui' => $form->settings->steps,
            'presentation' => $form->settings->conversational() ? 'conversation' : 'classic',
            'prefill_from_query' => $form->settings->prefillFromQuery,
            'min_submit_seconds' => $form->settings->minSubmitSeconds(),
            'steps' => array_map(
                static fn (FormStep $step): array => [
                    'id' => $step->id,
                    'title' => $step->title,
                    'review' => $step->review,
                    'next' => [
                        'rules' => array_map(
                            static fn (array $branch): array => ['condition' => $branch['condition']->toArray(), 'target' => $branch['target']],
                            $step->branches,
                        ),
                        'default' => $step->defaultTarget,
                    ],
                    'fields' => array_map(
                        static fn (FormField $field): array => [
                            'key' => $field->key,
                            'type' => $field->type->value,
                            'label' => $field->label,
                            'required' => $field->required,
                            'required_when' => $field->requiredWhen->toArray(),
                            'visible_when' => $field->visibleWhen->toArray(),
                            'validation' => $field->validation,
                            'multiple' => (bool) ($field->layout['multiple'] ?? false),
                            // Labels, so an answer can be read back as the visitor chose it.
                            'options' => array_map(static fn (array $option): array => ['value' => $option['value'], 'label' => $option['label']], $field->options),
                        ],
                        $step->fields,
                    ),
                ],
                $form->schema->steps,
            ),
        ];

        $json = json_encode($model, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return '<script type="application/json" data-nc-form-model="' . $this->escape($form->id) . '">'
            . ($json === false ? '{}' : $json) . '</script>';
    }

    // ── Answer placeholders ────────────────────────────────────

    /** `{{key}}` in a step or success text, naming an earlier answer. */
    public const TEMPLATE_PATTERN = '/\{\{\s*([a-z][a-z0-9_]*)\s*\}\}/';

    /**
     * The text as it reads before anything is answered: every placeholder
     * gone, and the comma or space it leaves before a full stop or question
     * mark with it ("Passt alles, {{name}}?" → "Passt alles?"). The runtime
     * applies the same rule with the answers filled in.
     */
    public static function fillTemplate(string $text): string
    {
        if (!str_contains($text, '{{')) {
            return $text;
        }
        $filled = (string) preg_replace(self::TEMPLATE_PATTERN, '', $text);
        $filled = (string) preg_replace('/[ \t]*,[ \t]*([?!.:;])/u', '$1', $filled);
        $filled = (string) preg_replace('/[ \t]+([?!.,:;])/u', '$1', $filled);
        $filled = (string) preg_replace('/[ \t]{2,}/u', ' ', $filled);

        return trim($filled);
    }

    /** The raw text for the runtime, only where there is something to fill. */
    private function templateAttribute(string $text): string
    {
        return preg_match(self::TEMPLATE_PATTERN, $text) === 1 ? ' data-nc-template="' . $this->escape($text) . '"' : '';
    }

    // ── Attribute helpers ──────────────────────────────────────

    private function placeholder(FormField $field): string
    {
        return $field->placeholder === null ? '' : ' placeholder="' . $this->escape($field->placeholder) . '"';
    }

    private function lengthAttributes(FormField $field): string
    {
        $out = '';
        if (($field->validation['min_length'] ?? null) !== null) {
            $out .= ' minlength="' . (int) $field->validation['min_length'] . '"';
        }
        if (($field->validation['max_length'] ?? null) !== null) {
            $out .= ' maxlength="' . (int) $field->validation['max_length'] . '"';
        }
        if (($field->validation['pattern'] ?? null) !== null) {
            $out .= ' pattern="' . $this->escape((string) $field->validation['pattern']) . '"';
        }

        return $out;
    }

    private function rangeAttributes(FormField $field): string
    {
        if (!$field->type->supports(FieldType::CAP_RANGE) && !$field->type->supports(FieldType::CAP_DATE_RANGE)) {
            return '';
        }
        $out = '';
        foreach (['min', 'max'] as $bound) {
            $value = $field->validation[$bound] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            // A relative date bound ("tomorrow", "+2 days") is not a value an
            // input understands, and resolving it here would freeze it into a
            // page that may be served for weeks. The runtime resolves it in
            // the visitor's browser; the server resolves it on submission.
            if ($field->type->supports(FieldType::CAP_DATE_RANGE) && !self::isLiteralBound($field->type, (string) $value)) {
                $out .= ' data-nc-' . $bound . '-relative="' . $this->escape((string) $value) . '"';
                continue;
            }
            $out .= ' ' . $bound . '="' . $this->escape((string) $value) . '"';
        }
        if (($field->validation['step'] ?? null) !== null) {
            $out .= ' step="' . $this->escape((string) $field->validation['step']) . '"';
        }

        return $out;
    }

    /** Whether a date/time bound is already in the format its input expects. */
    private static function isLiteralBound(FieldType $type, string $value): bool
    {
        return preg_match(match ($type) {
            FieldType::Date => '/^\d{4}-\d{2}-\d{2}$/',
            FieldType::Time => '/^\d{2}:\d{2}(:\d{2})?$/',
            default => '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/',
        }, $value) === 1;
    }

    /** Whether one control can send several values under its own name. */
    private function submitsMany(FormField $field): bool
    {
        return $field->type->isMultiValue()
            || ($field->layout['multiple'] ?? false) === true
            || ($field->type === FieldType::File && (int) ($field->validation['max_files'] ?? 1) > 1);
    }

    private function fileAttributes(FormField $field): string
    {
        if ($field->type !== FieldType::File) {
            return '';
        }
        $out = '';
        /** @var list<string> $accept */
        $accept = $field->validation['accept'] ?? [];
        if ($accept !== []) {
            $out .= ' accept="' . $this->escape(implode(',', $accept)) . '"';
        }
        if ((int) ($field->validation['max_files'] ?? 1) > 1) {
            $out .= ' multiple';
        }

        return $out . ' data-nc-max-size="' . (int) ($field->validation['max_file_size'] ?? FormSchema::DEFAULT_FILE_BYTES) . '"';
    }

    private function valueAttribute(FormField $field): string
    {
        if ($field->type === FieldType::File) {
            return '';
        }
        if ($field->type->isBoolean()) {
            return ' value="1"' . ($field->default === true ? ' checked' : '');
        }
        $default = $field->default;
        if ($default === null || is_array($default) || $default === '') {
            return '';
        }

        return ' value="' . $this->escape((string) $default) . '"';
    }

    private function domId(RenderableForm $form, string $suffix): string
    {
        return 'nc-' . substr(preg_replace('/[^a-z0-9]/i', '', $form->id) ?: 'form', -10) . '-' . $this->token($suffix);
    }

    private function token(string $value): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/i', '-', strtolower($value)), '-') ?: 'x';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

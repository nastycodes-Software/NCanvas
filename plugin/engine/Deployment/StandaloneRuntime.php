<?php

declare(strict_types=1);

namespace NCanvas\Engine\Deployment;

use NCanvas\Engine\Forms\FormAction;
use NCanvas\Engine\Forms\FormField;
use NCanvas\Engine\Forms\RenderableForm;

/**
 * Turns NCanvas's form definitions into the configuration the deployed
 * runtime reads.
 *
 * The `WebForm` stays the source of truth. What this produces is the same form,
 * expressed as data a small PHP runtime on somebody else's webspace can enforce
 * without an NCanvas installation behind it: the fields, their types, their
 * rules, and — for uploads — exactly what may be sent and how much of it.
 *
 * Nothing is widened on the way out. A field the form does not have does not
 * appear here, so a request that invents one is submitting a field that never
 * existed; and every upload limit is the *minimum* of what the form allows and
 * what the runtime allows.
 */
final class StandaloneRuntime
{
    /**
     * The forms, as the runtime's `runtime.json` carries them.
     *
     * @param list<RenderableForm> $forms
     * @param string $secret this deployment's runtime secret, for the values derived from it
     * @return list<array<string, mixed>>
     */
    public static function exportForms(array $forms, string $secret = ''): array
    {
        $exported = [];

        foreach ($forms as $form) {
            $exported[] = [
                'id' => $form->id,
                'name' => $form->name,
                'revision' => $form->revision,
                'honeypot' => $form->settings->honeypotEnabled() ? self::honeypotField($form->id, $secret) : '',
                'min_submit_seconds' => $form->settings->minSubmitSeconds(),
                'success_message' => (string) ($form->settings->success['message'] ?? 'Thank you.'),
                'redirect_url' => ($form->settings->success['mode'] ?? '') === 'redirect'
                    ? (string) ($form->settings->success['redirect_url'] ?? '')
                    : '',
                'fields' => array_map(self::exportField(...), $form->schema->fields()),
                'spam' => self::exportSpamPolicy($form, $secret),
                'email_actions' => self::exportEmailActions($form),
            ];
        }

        return $exported;
    }

    /**
     * The honeypot's field name for this form on this deployment.
     *
     * A trap called `website` on every NCanvas site in the world is a trap
     * every bot author has already read about. Derived from the deployment's own
     * secret, it differs per form and per site, so recognising it costs an
     * attacker a visit to that specific form rather than a line in a template.
     * Deterministic, because the exported HTML has to be byte-identical for the
     * same content — a random name per build would make every deployment think
     * the whole site had changed.
     */
    public static function honeypotField(string $formId, string $secret): string
    {
        if ($secret === '') {
            return '_honeypot';
        }

        // Shaped like something a form would plausibly have, because a name
        // that looks generated is as good as a label saying "trap".
        $digest = hash_hmac('sha256', 'honeypot|' . $formId, $secret);
        $names = ['company_url', 'website_url', 'contact_ref', 'address_2', 'user_link', 'homepage'];

        return $names[hexdec(substr($digest, 0, 2)) % count($names)] . '_' . substr($digest, 2, 6);
    }

    /**
     * What the deployed runtime enforces against robots for this form.
     *
     * The numbers are the form's own settings, resolved through its protection
     * level, plus the honeypot's derived name. Nothing here is negotiable from
     * the request side: this file is written into the private runtime root and
     * a submission has no way to reach it.
     *
     * @return array<string, mixed>
     */
    private static function exportSpamPolicy(RenderableForm $form, string $secret): array
    {
        $security = $form->settings->security;
        $rate = is_array($security['rate_limit'] ?? null) ? $security['rate_limit'] : [];

        return [
            'level' => $form->settings->protectionLevel(),
            'honeypot' => $form->settings->honeypotEnabled(),
            'honeypot_field' => self::honeypotField($form->id, $secret),
            'challenge' => (bool) ($security['challenge'] ?? true),
            'replay_protection' => (bool) ($security['replay_protection'] ?? true),
            'min_submit_seconds' => $form->settings->minSubmitSeconds(),
            'max_form_age_seconds' => $form->settings->maxFormAgeSeconds(),
            'rate_limit' => [
                'max' => (int) ($rate['max'] ?? 5),
                'window_seconds' => (int) ($rate['window_seconds'] ?? 600),
                'global_max' => (int) ($rate['global_max'] ?? 0),
                'global_window_seconds' => (int) ($rate['global_window_seconds'] ?? 3600),
            ],
            'duplicate_window_seconds' => $form->settings->duplicateWindow(),
            'content_heuristics' => is_array($security['content_heuristics'] ?? null)
                ? $security['content_heuristics']
                : ['enabled' => false],
            'proof_of_work' => $form->settings->proofOfWork(),
            'origin_check' => (bool) ($security['origin_check'] ?? true),
            'require_origin' => (bool) ($security['require_origin'] ?? false),
            'silent_reject' => (bool) ($security['silent_reject'] ?? true),
            'log_retention_days' => (int) ($security['log_retention_days'] ?? 14),
        ];
    }

    /**
     * The e-mails this form sends, as the runtime will send them.
     *
     * This is the boundary where a *configured* field reference becomes a
     * *usable* one. A recipient that names a field is exported with
     * `allowed: true` only when the schema being exported still has that field
     * and it is still an address field; otherwise the reference travels but the
     * runtime refuses to resolve it. An author who changes an e-mail field to a
     * text field therefore stops mailing to it, immediately and without the
     * deployment failing.
     *
     * Addresses themselves are re-validated here rather than trusted from
     * storage, so a row edited in the database directly cannot put a header
     * into a deployed release.
     *
     * @return list<array<string, mixed>>
     */
    private static function exportEmailActions(RenderableForm $form): array
    {
        $exported = [];

        foreach ($form->emailActions() as $action) {
            $config = $action->config;
            $exported[] = [
                'id' => $action->id,
                'label' => $action->label,
                'enabled' => true,
                'to' => self::exportRecipients($config['to'] ?? [], $form),
                'cc' => self::exportRecipients($config['cc'] ?? [], $form),
                'bcc' => self::exportRecipients($config['bcc'] ?? [], $form),
                'reply_to' => ($config['reply_to'] ?? null) === null
                    ? null
                    : (self::exportRecipients([$config['reply_to']], $form)[0] ?? null),
                'from_name' => (string) ($config['from_name'] ?? ''),
                'from_address' => (string) ($config['from_address'] ?? ''),
                'subject' => (string) ($config['subject'] ?? ''),
                'html_template' => (string) ($config['html_template'] ?? ''),
                'text_template' => (string) ($config['text_template'] ?? ''),
                'attach_uploads' => (bool) ($config['attach_uploads'] ?? false),
            ];
        }

        return $exported;
    }

    /**
     * @param mixed $recipients
     * @return list<array{kind: string, value: string, allowed?: bool}>
     */
    private static function exportRecipients(mixed $recipients, RenderableForm $form): array
    {
        $exported = [];

        foreach ((array) $recipients as $recipient) {
            if (!is_array($recipient)) {
                continue;
            }
            $kind = (string) ($recipient['kind'] ?? FormAction::RECIPIENT_ADDRESS);
            $value = (string) ($recipient['value'] ?? '');
            if ($value === '' || preg_match('~[\r\n\x00]~', $value) === 1) {
                continue;
            }

            if ($kind === FormAction::RECIPIENT_FIELD) {
                $field = $form->schema->findField($value);
                $exported[] = [
                    'kind' => FormAction::RECIPIENT_FIELD,
                    'value' => $value,
                    'allowed' => $field !== null && $field->type->value === FormAction::RECIPIENT_FIELD_TYPE,
                ];
                continue;
            }

            if (filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
                $exported[] = ['kind' => FormAction::RECIPIENT_ADDRESS, 'value' => $value];
            }
        }

        return $exported;
    }

    /**
     * One field, as the runtime enforces it.
     *
     * @return array<string, mixed>
     */
    private static function exportField(FormField $field): array
    {
        $exported = [
            'key' => $field->key,
            'label' => $field->label,
            'type' => $field->type->value,
            // A conditionally required field is exported as optional: the
            // condition depends on other answers, and the runtime deliberately
            // does not re-implement the client's conditional logic. The browser
            // enforces that part; the server enforces what is absolute.
            'required' => $field->required && $field->visibleWhen->isEmpty(),
        ];

        $options = $field->optionValues();
        if ($options !== []) {
            $exported['options'] = $options;
        }
        if ($field->type->isMultiValue()) {
            $exported['multiple'] = true;
        }

        foreach (['min_length', 'max_length', 'pattern'] as $rule) {
            if (isset($field->validation[$rule]) && $field->validation[$rule] !== null && $field->validation[$rule] !== '') {
                $exported[$rule] = $field->validation[$rule];
            }
        }
        // Ranges of numbers and dates. A date bound may be relative
        // ("tomorrow"); the runtime resolves it when the answer arrives.
        if ($field->type->supports(\NCanvas\Engine\Forms\FieldType::CAP_RANGE) || $field->type->supports(\NCanvas\Engine\Forms\FieldType::CAP_DATE_RANGE)) {
            foreach (['min', 'max'] as $bound) {
                $value = $field->validation[$bound] ?? null;
                if ($value !== null && $value !== '') {
                    $exported[$bound] = $value;
                }
            }
        }

        if ($field->type->value === 'file') {
            $exported += self::exportUploadRules($field);
        }

        return $exported;
    }

    /**
     * A file field's rules, split the way the runtime checks them.
     *
     * The form's `accept` list mixes extensions and MIME types, because that is
     * what an HTML `accept` attribute is. The runtime checks them separately
     * and requires *both* to pass when both are given: a MIME allowlist alone
     * lets `evil.php` through if the bytes look like an image, and an extension
     * allowlist alone lets a PHP script through named `.jpg`.
     *
     * @return array<string, mixed>
     */
    private static function exportUploadRules(FormField $field): array
    {
        $extensions = [];
        $mimeTypes = [];

        foreach ((array) ($field->validation['accept'] ?? []) as $token) {
            $token = strtolower(trim((string) $token));
            if ($token === '') {
                continue;
            }
            str_starts_with($token, '.')
                ? $extensions[] = ltrim($token, '.')
                : $mimeTypes[] = $token;
        }

        $rules = [
            'max_file_bytes' => (int) ($field->validation['max_file_size'] ?? 5 * 1024 * 1024),
            'max_files' => (int) ($field->validation['max_files'] ?? 1),
            'multiple' => (int) ($field->validation['max_files'] ?? 1) > 1,
        ];
        if ($extensions !== []) {
            $rules['allowed_extensions'] = array_values(array_unique($extensions));
        }
        if ($mimeTypes !== []) {
            $rules['allowed_mime_types'] = array_values(array_unique($mimeTypes));
        }

        return $rules;
    }
}

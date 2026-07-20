<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Engine\Deployment\StandaloneRuntime;
use NCanvas\Engine\Domain\WebForm;
use NCanvas\Engine\Forms\FormAction;
use NCanvas\Engine\Forms\FormField;
use NCanvas\Engine\Forms\StandaloneCode;

/**
 * Showing an author the e-mail their form will send, before it sends one.
 *
 * Two things happen here and they are deliberately different:
 *
 * ```
 * preview     renders the message from sample answers — sends nothing
 * test        sends that message to one address the author typed
 * ```
 *
 * Both go through the deployed runtime's own composer and template renderer
 * ({@see StandaloneCode}), not through a second implementation written for the
 * editor. A preview produced by different code from the one that sends the mail
 * is a preview of nothing, and would drift the first time either side changed.
 *
 * A test message is NCanvas reaching out over the webspace's configured
 * transport, so that an author can prove a template before deploying. It is not
 * the delivery path a submission takes: that one runs on the customer's own
 * server, with NCanvas switched off, and shares only the code.
 */
final class WebFormMailService
{
    public function __construct(
        private readonly WebFormService $forms,
        private readonly \NCanvas\Engine\Support\WebFormUploadStorage $uploads,
    ) {
    }

    /**
     * The message this action would produce for these answers.
     *
     * @param array<string, mixed> $action the action as the editor currently has it, unsaved
     * @param array<string, mixed> $sampleValues answers to render with, filled in where absent
     * @return array<string, mixed>
     */
    public function preview(string $workspaceId, string $formId, array $action, array $sampleValues = []): array
    {
        StandaloneCode::require();

        $form = $this->forms->getForm($workspaceId, $formId);
        // Parsed rather than trusted: the preview must refuse exactly what
        // saving would refuse, so an author never previews a configuration the
        // form cannot hold — and sees the same message.
        $parsed = FormAction::fromArray(self::asAction($action), 0, $form->schema);

        $values = $this->sampleValues($form, $sampleValues);
        $exported = $this->exportAction($form, $parsed);
        $context = \NCanvas\Framework\Standalone\MailAction::context(
            $this->exportForm($form),
            $values,
            'sub_' . str_repeat('0', 8) . 'preview',
            gmdate('Y-m-d H:i:s') . ' UTC',
        );

        $plan = self::previewPlan($exported, $context, $this->senderDefaults());

        return [
            'ok' => $plan['ok'],
            'reason' => $plan['reason'],
            'to' => $plan['to'],
            'cc' => $plan['cc'],
            'bcc' => $plan['bcc'],
            'from' => $plan['from'],
            'from_name' => $plan['from_name'],
            'reply_to' => $plan['reply_to'],
            'subject' => $plan['subject'],
            'html' => $plan['html'],
            'text' => $plan['text'],
            'sample_values' => $values,
            'warnings' => $this->warnings($form, $parsed, $plan),
        ];
    }

    /**
     * The composed message, also when it could not be sent yet.
     *
     * Composing stops at a missing recipient or sender, which would leave an
     * author with an empty preview while they write the text. The message is
     * then composed with stand-in addresses, which are taken out again: `ok`
     * and `reason` still say that it is not deliverable, and why.
     *
     * @param array<string, mixed> $action the exported action
     * @param array<string, mixed> $context
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    public static function previewPlan(array $action, array $context, array $defaults): array
    {
        $plan = \NCanvas\Framework\Standalone\MailAction::compose($action, $context, $defaults);
        if ($plan['ok']) {
            return $plan;
        }

        $standIn = 'preview@example.invalid';
        $shown = $action;
        if ($plan['reason'] === 'no_recipient') {
            $shown['to'] = [['kind' => \NCanvas\Framework\Standalone\MailAction::ADDRESS, 'value' => $standIn]];
        }
        if (\NCanvas\Framework\Standalone\MailAction::address((string) ($defaults['from'] ?? '')) === null) {
            $defaults['from'] = $standIn;
        }
        $composed = \NCanvas\Framework\Standalone\MailAction::compose($shown, $context, $defaults);

        return [
            'ok' => false,
            'reason' => $plan['reason'],
            'to' => array_values(array_diff($composed['to'], [$standIn])),
            'from' => $composed['from'] === $standIn ? '' : $composed['from'],
        ] + $composed;
    }

    /**
     * Send that message, once, to one address. The configured recipients are not
     * used: trying out a template must never send a customer a fake enquiry.
     *
     * @param array<string, mixed> $action
     * @param array<string, mixed> $sampleValues
     * @return array{ok: bool, stage: string, message: string, transport: string}
     */
    public function sendTest(string $workspaceId, string $formId, array $action, string $recipient, array $sampleValues = []): array
    {
        StandaloneCode::require();

        if (\NCanvas\Framework\Standalone\MailAction::address($recipient) === null) {
            throw UserFacingException::invalid('web.errors.mail_test_recipient_invalid');
        }
        $preview = $this->preview($workspaceId, $formId, $action, $sampleValues);
        if (!$preview['ok']) {
            return ['ok' => false, 'stage' => 'configuration', 'message' => 'This action has no recipient, so there is nothing to send.', 'transport' => 'wp_mail'];
        }
        $error = $this->send(['to' => [$recipient], 'cc' => [], 'bcc' => []] + $preview);

        return ['ok' => $error === null, 'stage' => $error === null ? 'sent' : 'send', 'message' => $error ?? 'Sent.', 'transport' => 'wp_mail'];
    }

    /**
     * Send a real submission's e-mail.
     *
     * @return string one line for the submission's action log
     * @throws \RuntimeException when the message could not be sent
     */
    public function deliver(FormAction $action, WebForm $form, \NCanvas\Engine\Domain\WebFormSubmission $submission): string
    {
        StandaloneCode::require();

        $exported = $this->exportAction($form, $action);
        $context = \NCanvas\Framework\Standalone\MailAction::context($this->exportForm($form), $submission->values, $submission->id, $submission->createdAt);
        $plan = \NCanvas\Framework\Standalone\MailAction::compose($exported, $context, $this->senderDefaults());
        if (!$plan['ok']) {
            throw new \RuntimeException(\NCanvas\t('web.errors.mail_nothing_configured'));
        }
        $attachments = [];
        if ($action->config['attach_uploads'] ?? false) {
            foreach ($submission->files as $file) {
                $path = $this->uploads->pathFor($form->id, (string) ($file['stored_name'] ?? ''));
                if ($path !== null) {
                    $attachments[(string) ($file['name'] ?? basename($path))] = $path;
                }
            }
        }
        $error = $this->send($plan, $attachments);
        if ($error !== null) {
            throw new \RuntimeException($error);
        }

        return \NCanvas\t('web.forms.result.sent', ['count' => count($plan['to']) + count($plan['cc']) + count($plan['bcc'])]);
    }

    /**
     * @param array<string, mixed> $plan
     * @param array<string, string> $attachments display name => file
     * @return string|null why it could not be sent
     */
    private function send(array $plan, array $attachments = []): ?string
    {
        $clean = static fn (string $value): string => str_replace(['"', "\r", "\n"], '', $value);
        $headers = ['From: "' . $clean((string) $plan['from_name']) . '" <' . $plan['from'] . '>'];
        foreach (['cc' => 'Cc', 'bcc' => 'Bcc'] as $key => $header) {
            foreach ($plan[$key] as $address) {
                $headers[] = $header . ': ' . $address;
            }
        }
        if (($plan['reply_to'] ?? null) !== null && $plan['reply_to'] !== '') {
            $headers[] = 'Reply-To: ' . $plan['reply_to'];
        }
        $html = $plan['html'] ?? null;
        if ($html !== null) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        }
        $error = null;
        $failed = static function (\WP_Error $e) use (&$error): void {
            $error = $e->get_error_message();
        };
        $plain = static function (\PHPMailer\PHPMailer\PHPMailer $mailer) use ($html, $plan): void {
            if ($html !== null) {
                $mailer->AltBody = (string) $plan['text'];
            }
        };
        add_action('wp_mail_failed', $failed);
        add_action('phpmailer_init', $plain);
        try {
            $sent = wp_mail($plan['to'], (string) $plan['subject'], (string) ($html ?? $plan['text']), $headers, $attachments);
        } finally {
            remove_action('wp_mail_failed', $failed);
            remove_action('phpmailer_init', $plain);
        }

        return $sent ? null : ($error ?? \NCanvas\t('web.errors.mail_not_sent'));
    }

    /**
     * The tokens this form offers, for the editor's "insert field" menu.
     *
     * @return array<string, mixed>
     */
    public function tokens(string $workspaceId, string $formId): array
    {
        StandaloneCode::require();

        $form = $this->forms->getForm($workspaceId, $formId);
        $fields = array_map(
            static fn (FormField $field): array => ['key' => $field->key, 'label' => $field->label],
            $form->schema->fields(),
        );

        return [
            'tokens' => \NCanvas\Framework\Standalone\MailTemplate::catalog($fields),
            // Which fields may stand in for an address. Everything else would
            // let a visitor choose where their submission is mailed.
            'address_fields' => array_values(array_map(
                static fn (FormField $field): array => ['key' => $field->key, 'label' => $field->label],
                array_filter(
                    $form->schema->fields(),
                    static fn (FormField $field): bool => $field->type->value === FormAction::RECIPIENT_FIELD_TYPE,
                ),
            )),
        ];
    }

    // ── Internals ──────────────────────────────────────────────

    /**
     * The action, whichever way the caller expressed it.
     *
     * The studio's editor holds an action and sends its `config`, because that
     * is the only part the author edits; a caller with a whole action in hand
     * should not have to take it apart. Both are accepted, distinguished by
     * whether there is a `config` key — the one thing an e-mail configuration
     * itself never has.
     *
     * @param array<string, mixed> $action
     * @return array<string, mixed>
     */
    private static function asAction(array $action): array
    {
        if (isset($action['config']) && is_array($action['config'])) {
            return ['type' => FormAction::TYPE_EMAIL] + $action;
        }

        return [
            'type' => FormAction::TYPE_EMAIL,
            'label' => is_string($action['label'] ?? null) ? $action['label'] : \NCanvas\t('web.forms.catalog.action.email_short'),
            'config' => $action,
        ];
    }

    /**
     * Answers to render a preview with.
     *
     * Generated from each field's *type*, never from its name: a template built
     * around the assumption that a field called `message` is the message is
     * wrong for the first form that calls it `anliegen`. Anything the author
     * supplies wins.
     *
     * @param array<string, mixed> $supplied
     * @return array<string, mixed>
     */
    private function sampleValues(WebForm $form, array $supplied): array
    {
        $values = [];

        foreach ($form->schema->fields() as $field) {
            if (array_key_exists($field->key, $supplied) && is_scalar($supplied[$field->key])) {
                $values[$field->key] = (string) $supplied[$field->key];
                continue;
            }

            $options = $field->optionValues();
            $values[$field->key] = match ($field->type->value) {
                'email' => 'max.mustermann@example.com',
                'tel' => '+49 30 1234567',
                'url' => 'https://example.com',
                'number' => '42',
                'date' => gmdate('Y-m-d'),
                'time' => '14:30',
                'datetime' => gmdate('Y-m-d\TH:i'),
                'textarea' => "Sample answer for “{$field->label}”.\nIt runs to a second line, so the layout can be judged.",
                'checkbox' => true,
                'select', 'radio' => (string) ($options[0] ?? 'Option A'),
                'checkbox_group' => array_slice($options, 0, 2) ?: ['Option A', 'Option B'],
                'file' => 'document.pdf',
                default => 'Sample ' . mb_strtolower($field->label),
            };
        }

        return $values;
    }

    /** @return array<string, mixed> */
    private function exportForm(WebForm $form): array
    {
        return [
            'id' => $form->id,
            'name' => $form->name,
            'fields' => array_map(
                static fn (FormField $field): array => [
                    'key' => $field->key,
                    'label' => $field->label,
                    'type' => $field->type->value,
                ],
                $form->schema->fields(),
            ),
        ];
    }

    /**
     * One action, in the shape the deployed runtime reads.
     *
     * Produced by the exporter, so the preview resolves recipients under exactly
     * the rule the deployed site applies — including which field references are
     * allowed to be addresses at all.
     *
     * @return array<string, mixed>
     */
    private function exportAction(WebForm $form, FormAction $action): array
    {
        $renderable = new \NCanvas\Engine\Forms\RenderableForm(
            $form->id,
            $form->name,
            $form->revision,
            $form->schema,
            $form->settings,
            [$action],
        );

        return StandaloneRuntime::exportForms([$renderable])[0]['email_actions'][0]
            ?? ['id' => $action->id, 'label' => $action->label];
    }

    /**
     * What an author should know before they deploy this.
     *
     * @param array<string, mixed> $plan
     * @return list<string>
     */
    private function warnings(WebForm $form, FormAction $action, array $plan): array
    {
        $warnings = [];
        $keys = array_map(static fn (FormField $field): string => $field->key, $form->schema->fields());

        foreach (['subject' => 'Subject', 'html_template' => 'HTML body', 'text_template' => 'Plain text body', 'from_name' => 'Sender name'] as $key => $label) {
            $unknown = \NCanvas\Framework\Standalone\MailTemplate::unknownTokens((string) ($action->config[$key] ?? ''), $keys);
            if ($unknown !== []) {
                $warnings[] = sprintf('%s uses %s, which nothing will fill in.', $label, implode(', ', $unknown));
            }
        }

        foreach (['to' => 'To', 'cc' => 'CC', 'bcc' => 'BCC'] as $key => $label) {
            foreach ((array) ($action->config[$key] ?? []) as $recipient) {
                if (($recipient['kind'] ?? '') !== FormAction::RECIPIENT_FIELD) {
                    continue;
                }
                $field = $form->schema->findField((string) $recipient['value']);
                if ($field === null || $field->type->value !== FormAction::RECIPIENT_FIELD_TYPE) {
                    $warnings[] = sprintf('%s points at [%s], which is not an e-mail field, so nothing is sent to it.', $label, (string) $recipient['value']);
                }
            }
        }

        if (($plan['html'] ?? null) === null && trim((string) ($action->config['text_template'] ?? '')) === '') {
            $warnings[] = 'Neither body is filled in, so the message falls back to a list of every answer.';
        }

        return $warnings;
    }

    /**
     * WordPress's own sender, with the filters mail plugins set it through.
     *
     * @return array{from: string, from_name: string}
     */
    private function senderDefaults(): array
    {
        $host = preg_replace('/^www\./', '', (string) wp_parse_url(network_home_url(), PHP_URL_HOST));

        return [
            // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- WordPress' own filters.
            'from' => (string) apply_filters('wp_mail_from', 'wordpress@' . $host),
            'from_name' => (string) apply_filters('wp_mail_from_name', wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES)),
            // phpcs:enable
        ];
    }

}

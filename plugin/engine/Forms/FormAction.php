<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Forms;

/**
 * A structured action executed after a successful submission.
 *
 * Actions are ordered and each declares what happens when it fails. There is no
 * arbitrary-code action type by design: notifications, webhooks and NCanvas
 * Action flows cover the useful surface without handing a form author an
 * execution primitive.
 */
final class FormAction
{
    public const TYPE_STORE = 'store';
    public const TYPE_EMAIL = 'email';
    public const TYPE_NOTIFY = 'notify';
    public const TYPE_WEBHOOK = 'webhook';

    public const TYPES = [self::TYPE_STORE, self::TYPE_EMAIL, self::TYPE_NOTIFY, self::TYPE_WEBHOOK];

    public const ON_FAILURE_CONTINUE = 'continue';
    public const ON_FAILURE_FAIL = 'fail';

    /** Recipient kinds. An address the author typed, or an answer the visitor gave. */
    public const RECIPIENT_ADDRESS = 'address';
    public const RECIPIENT_FIELD = 'field';

    /** How many addresses one header may name. */
    public const MAX_RECIPIENTS = 25;

    /** The field type an author may point a recipient at. */
    public const RECIPIENT_FIELD_TYPE = 'email';

    /** @param array<string, mixed> $config */
    private function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $label,
        public readonly bool $enabled,
        public readonly string $onFailure,
        public readonly array $config,
    ) {
    }

    /** The default action list for a newly created form: keep the submission. */
    /** @return list<self> */
    public static function defaults(): array
    {
        return [self::fromArray(['type' => self::TYPE_STORE, 'label' => \NCanvas\t('web.forms.catalog.action.store.label')], 0)];
    }

    /**
     * A sensible e-mail to start from, for a form of any shape.
     *
     * Deliberately generic. Guessing at field names — assuming a form has one
     * called `message`, or that `name` means the sender — produces a template
     * that is subtly wrong for most forms and confidently wrong for some. A
     * table of everything that was filled in is right for all of them, and an
     * author who wants "Neue Anfrage von {{field.name}}" writes exactly that.
     *
     * @return array<string, mixed>
     */
    public static function defaultEmailConfig(): array
    {
        $words = [':submitted' => \NCanvas\t('web.forms.mail.submitted'), ':submission' => \NCanvas\t('web.forms.mail.submission')];

        return [
            'to' => [],
            'cc' => [],
            'bcc' => [],
            'reply_to' => null,
            'from_name' => '{{form.name}}',
            'from_address' => null,
            'subject' => \NCanvas\t('web.forms.mail.subject'),
            'html_template' => strtr(self::DEFAULT_HTML, $words),
            'text_template' => strtr(self::DEFAULT_TEXT, $words),
            'attach_uploads' => false,
        ];
    }

    /** A plain, readable HTML notification that works in every mail client. */
    private const DEFAULT_HTML = <<<'HTML'
<div style="font:400 14px/1.6 system-ui,-apple-system,Segoe UI,sans-serif;color:#0f172a;">
  <h2 style="margin:0 0 4px;font-size:17px;font-weight:600;">{{form.name}}</h2>
  <p style="margin:0 0 20px;font-size:13px;color:#64748b;">:submitted {{submission.created_at}}</p>

  {{all_fields_table}}

  <p style="margin:24px 0 0;padding-top:12px;border-top:1px solid #e2e8f0;font-size:11px;color:#94a3b8;">
    :submission {{submission.id}}
  </p>
</div>
HTML;

    private const DEFAULT_TEXT = <<<'TEXT'
{{form.name}}
:submitted {{submission.created_at}}

{{all_fields}}

--
:submission {{submission.id}}
TEXT;

    /**
     * @param array<string, mixed>|mixed $data
     * @param FormSchema|null $schema the form this action belongs to, when a
     *        cross-check against its fields is possible
     * @throws FormSchemaException
     */
    public static function fromArray(mixed $data, int $position, ?FormSchema $schema = null): self
    {
        if (!is_array($data)) {
            throw new FormSchemaException('Action #' . ($position + 1) . ' must be an object.');
        }
        $subject = \NCanvas\t('web.forms.action_error.subject', ['number' => $position + 1]);
        $type = is_string($data['type'] ?? null) ? strtolower(trim($data['type'])) : '';
        if (!in_array($type, self::TYPES, true)) {
            throw new FormSchemaException("{$subject} has an unknown type.");
        }
        $onFailure = is_string($data['on_failure'] ?? null) ? strtolower(trim($data['on_failure'])) : self::ON_FAILURE_CONTINUE;
        if (!in_array($onFailure, [self::ON_FAILURE_CONTINUE, self::ON_FAILURE_FAIL], true)) {
            throw new FormSchemaException("{$subject} failure behaviour must be \"continue\" or \"fail\".");
        }
        if ($type === self::TYPE_STORE) {
            // Losing the submission because a later action failed would be worse
            // than reporting the failure, so storing always continues.
            $onFailure = self::ON_FAILURE_FAIL;
        }
        if ($type === self::TYPE_EMAIL) {
            // A mail server that is down must never turn a received enquiry
            // into a rejected one. The submission is stored first and the
            // delivery failure is recorded on it; the visitor is told their
            // request arrived, because it did. This is not configurable.
            $onFailure = self::ON_FAILURE_CONTINUE;
        }

        $config = is_array($data['config'] ?? null) ? $data['config'] : [];
        $enabled = (bool) ($data['enabled'] ?? true);

        return new self(
            id: FormField::identifier($data['id'] ?? null, 'act'),
            type: $type,
            label: self::text($data['label'] ?? null, 120) ?? self::defaultLabel($type),
            enabled: $enabled,
            onFailure: $onFailure,
            config: match ($type) {
                self::TYPE_STORE => self::storeConfig($config),
                self::TYPE_EMAIL => self::emailConfig($config, $subject, $schema),
                self::TYPE_NOTIFY => self::notifyConfig($config, $subject),
                self::TYPE_WEBHOOK => self::webhookConfig($config, $subject, $enabled),
                default => [],
            },
        );
    }

    /**
     * @param mixed $raw
     * @param FormSchema|null $schema the form these actions belong to
     * @return list<self>
     */
    public static function listFromArray(mixed $raw, ?FormSchema $schema = null): array
    {
        if ($raw === null) {
            return self::defaults();
        }
        if (!is_array($raw) || !array_is_list($raw)) {
            throw new FormSchemaException('Form actions must be a list.');
        }
        if (count($raw) > 20) {
            throw new FormSchemaException('A form may not define more than 20 actions.');
        }

        $actions = [];
        $ids = [];
        $storeSeen = false;
        foreach ($raw as $index => $entry) {
            $action = self::fromArray($entry, $index, $schema);
            if (isset($ids[$action->id])) {
                throw new FormSchemaException('Actions must have unique ids.');
            }
            if ($action->type === self::TYPE_STORE) {
                if ($storeSeen) {
                    throw new FormSchemaException('A form can store its submission only once.');
                }
                $storeSeen = true;
            }
            $ids[$action->id] = true;
            $actions[] = $action;
        }

        return $actions;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'label' => $this->label,
            'enabled' => $this->enabled,
            'on_failure' => $this->onFailure,
            'config' => $this->config,
        ];
    }

    public function isBlocking(): bool
    {
        return $this->onFailure === self::ON_FAILURE_FAIL;
    }

    /**
     * Whether this action makes the release need a mail transport.
     *
     * Asked by the deployment preflight, so that a form that e-mails is not
     * uploaded to a webspace that cannot send e-mail and discovered to be
     * broken by the first visitor who uses it.
     */
    public function sendsEmail(): bool
    {
        return $this->type === self::TYPE_EMAIL && $this->enabled;
    }

    private static function defaultLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_STORE => \NCanvas\t('web.forms.catalog.action.store.label'),
            self::TYPE_EMAIL => \NCanvas\t('web.forms.catalog.action.email.label'),
            self::TYPE_NOTIFY => \NCanvas\t('web.forms.catalog.action.notify.label'),
            self::TYPE_WEBHOOK => \NCanvas\t('web.forms.catalog.action.webhook.label'),
            default => \NCanvas\t('web.forms.catalog.action.generic'),
        };
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private static function storeConfig(array $config): array
    {
        return ['retain_days' => self::int($config['retain_days'] ?? null, 1, 3650, 'Retention')];
    }

    /**
     * Everything about one e-mail this form sends.
     *
     * Two rules do the security work, and both are enforced here rather than
     * anywhere downstream:
     *
     * 1. **A recipient is either an address the author typed or a field the
     *    author chose.** There is no third source. A browser cannot name a
     *    recipient because the request has no place to put one — the payload is
     *    the form's own fields and the protocol's own keys, and neither is ever
     *    consulted when addresses are assembled.
     * 2. **A field recipient must be an address field.** Pointing `To` at a
     *    free-text field would let a visitor decide where their submission is
     *    mailed; pointing it at a field typed as an e-mail address means the
     *    value has already been validated as one, and it is validated again
     *    before it becomes a header.
     *
     * Everything that becomes a header — subject, sender name, and the
     * addresses themselves — is refused here if it contains a line break, so
     * that header injection is impossible before any renderer sees it.
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private static function emailConfig(array $config, string $subject, ?FormSchema $schema): array
    {
        $to = self::recipients($config['to'] ?? [], "{$subject} “To”", $schema, true);
        $cc = self::recipients($config['cc'] ?? [], "{$subject} “CC”", $schema, true);
        $bcc = self::recipients($config['bcc'] ?? [], "{$subject} “BCC”", $schema, true);

        if ($to === [] && $cc === [] && $bcc === []) {
            throw new FormSchemaException(\NCanvas\t('web.forms.action_error.recipient', ['action' => $subject]));
        }

        $replyTo = self::recipients(
            isset($config['reply_to']) && $config['reply_to'] !== null && $config['reply_to'] !== ''
                ? [$config['reply_to']]
                : [],
            "{$subject} “Reply-To”",
            $schema,
            // A Reply-To may point at a plain field only when it is an address
            // field, same as a recipient: it is a header either way.
            true,
        );

        $fromAddress = self::text($config['from_address'] ?? null, 254);
        if ($fromAddress !== null && filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false) {
            throw new FormSchemaException(\NCanvas\t('web.forms.action_error.sender', ['action' => $subject]));
        }

        return [
            'to' => $to,
            'cc' => $cc,
            'bcc' => $bcc,
            'reply_to' => $replyTo[0] ?? null,
            // The sender's *name* may carry tokens — "{{form.name}}" is a
            // reasonable thing to put there — because a name is text. The
            // sender's *address* may not: an address that varies per submission
            // is a way to make a server relay for a stranger.
            'from_name' => self::header($config['from_name'] ?? null, 120, "{$subject} sender name"),
            'from_address' => $fromAddress,
            'subject' => self::header($config['subject'] ?? null, 200, "{$subject} subject") ?? \NCanvas\t('web.forms.mail.subject'),
            'html_template' => self::template($config['html_template'] ?? null, "{$subject} HTML body"),
            'text_template' => self::template($config['text_template'] ?? null, "{$subject} plain text body"),
            'attach_uploads' => (bool) ($config['attach_uploads'] ?? false),
        ];
    }

    /**
     * One header's worth of recipients.
     *
     * @param mixed $raw
     * @return list<array{kind: string, value: string}>
     */
    private static function recipients(mixed $raw, string $subject, ?FormSchema $schema, bool $allowFields): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        // A comma-separated string is accepted so that an older client, or a
        // paste out of a mail client, still means what it says.
        $entries = is_array($raw) ? $raw : array_map('trim', explode(',', (string) $raw));
        if (!array_is_list($entries)) {
            throw new FormSchemaException("{$subject} must be a list of recipients.");
        }
        if (count($entries) > self::MAX_RECIPIENTS) {
            throw new FormSchemaException("{$subject} may not name more than " . self::MAX_RECIPIENTS . ' recipients.');
        }

        $recipients = [];
        foreach ($entries as $entry) {
            $kind = self::RECIPIENT_ADDRESS;
            $value = '';

            if (is_array($entry)) {
                $kind = is_string($entry['kind'] ?? null) ? strtolower(trim($entry['kind'])) : self::RECIPIENT_ADDRESS;
                $value = trim((string) (is_scalar($entry['value'] ?? null) ? $entry['value'] : ''));
            } elseif (is_scalar($entry)) {
                $value = trim((string) $entry);
                // `{{field.email}}` typed into an address box means the field,
                // which is what the editor writes and what an author expects.
                if (preg_match('~^\{\{\s*field\.([A-Za-z0-9_]+)\s*\}\}$~', $value, $match) === 1) {
                    $kind = self::RECIPIENT_FIELD;
                    $value = $match[1];
                }
            }

            if ($value === '') {
                continue;
            }
            // Belt and braces: an address is validated below, but a line break
            // anywhere in a recipient is refused outright and by itself, so the
            // rule is visible where somebody looks for it.
            if (preg_match('~[\r\n\x00]~', $value) === 1) {
                throw new FormSchemaException("{$subject} may not contain line breaks.");
            }

            if ($kind === self::RECIPIENT_FIELD) {
                if (!$allowFields) {
                    throw new FormSchemaException("{$subject} cannot be taken from a form field.");
                }
                self::assertAddressField($value, $subject, $schema);
                $recipients[] = ['kind' => self::RECIPIENT_FIELD, 'value' => $value];
                continue;
            }

            if ($kind !== self::RECIPIENT_ADDRESS) {
                throw new FormSchemaException("{$subject} has an unknown recipient type.");
            }
            if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                throw new FormSchemaException(\NCanvas\t('web.forms.action_error.address', ['action' => $subject, 'value' => $value]));
            }
            $recipients[] = ['kind' => self::RECIPIENT_ADDRESS, 'value' => $value];
        }

        // Two identical recipients are one recipient.
        $unique = [];
        foreach ($recipients as $recipient) {
            $unique[$recipient['kind'] . '|' . strtolower($recipient['value'])] = $recipient;
        }

        return array_values($unique);
    }

    /**
     * A field may stand in for an address only if it *is* one.
     *
     * Checked when the schema is available, which is every path an author can
     * reach. Loading a stored form without one leaves the reference alone: the
     * export re-checks it against the schema it is exporting and refuses to
     * mark it usable, so a field that later changed type stops being a
     * recipient without the form becoming unopenable.
     */
    private static function assertAddressField(string $key, string $subject, ?FormSchema $schema): void
    {
        if ($schema === null) {
            return;
        }
        $field = $schema->findField($key);
        if ($field === null) {
            throw new FormSchemaException("{$subject} refers to the field [{$key}], which this form does not have.");
        }
        if ($field->type->value !== self::RECIPIENT_FIELD_TYPE) {
            throw new FormSchemaException(sprintf(
                '%s refers to [%s], which is a %s field. Only an e-mail field can be used as an address.',
                $subject,
                $field->label,
                $field->type->value,
            ));
        }
    }

    /** Text that ends up on one header line. */
    private static function header(mixed $value, int $maxLength, string $subject): ?string
    {
        $text = self::text($value, $maxLength);
        if ($text !== null && preg_match('~[\r\n\x00]~', $text) === 1) {
            throw new FormSchemaException("{$subject} may not contain line breaks.");
        }

        return $text;
    }

    /**
     * A mail body template.
     *
     * Stored as the author wrote it. There is nothing to sanitise: the body is
     * the author's own markup, and every *value* substituted into it is escaped
     * when it is rendered — which is where escaping belongs, because only the
     * renderer knows whether it is producing HTML or text.
     */
    private static function template(mixed $value, string $subject): string
    {
        $text = is_scalar($value) ? (string) $value : '';
        if (strlen($text) > 65536) {
            throw new FormSchemaException("{$subject} is too long (64 KB maximum).");
        }

        return $text;
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private static function notifyConfig(array $config, string $subject): array
    {
        $channel = is_string($config['channel'] ?? null) ? strtolower(trim($config['channel'])) : 'in_app';
        if (!in_array($channel, ['in_app', 'email', 'log'], true)) {
            throw new FormSchemaException("{$subject} notification channel must be in_app, email or log.");
        }
        $target = self::text($config['target'] ?? null, 200);
        if ($target === null) {
            throw new FormSchemaException(\NCanvas\t('web.forms.action_error.recipient', ['action' => $subject]));
        }
        if ($channel === 'email' && !filter_var($target, FILTER_VALIDATE_EMAIL) && !str_starts_with($target, 'role:') && !str_starts_with($target, 'user:')) {
            throw new FormSchemaException(\NCanvas\t('web.forms.action_error.notify', ['action' => $subject]));
        }

        return [
            'channel' => $channel,
            'target' => $target,
            'subject' => self::text($config['subject'] ?? null, 200) ?? \NCanvas\t('web.forms.mail.notify'),
            'severity' => in_array($config['severity'] ?? 'info', ['info', 'success', 'warning', 'error'], true) ? (string) ($config['severity'] ?? 'info') : 'info',
            'include_values' => (bool) ($config['include_values'] ?? true),
        ];
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private static function webhookConfig(array $config, string $subject, bool $enabled): array
    {
        $url = self::text($config['url'] ?? null, 2000);
        if ($url === null && $enabled) {
            throw new FormSchemaException("{$subject} needs a webhook URL.");
        }
        // A switched-off webhook may wait for its address: a form that moved
        // to another workspace arrives with it removed (the address often is
        // the credential), to be entered again before it is switched on.
        if ($url !== null) {
            $scheme = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
            $host = (string) wp_parse_url($url, PHP_URL_HOST);
            if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
                throw new FormSchemaException("{$subject} webhook URL must be an absolute http(s) URL.");
            }
        }
        $method = strtoupper(trim((string) ($config['method'] ?? 'POST')));
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            throw new FormSchemaException("{$subject} webhook method must be POST, PUT or PATCH.");
        }

        $headers = [];
        $rawHeaders = is_array($config['headers'] ?? null) ? $config['headers'] : [];
        foreach ($rawHeaders as $name => $value) {
            if (!is_string($name) || preg_match('/^[A-Za-z0-9-]{1,64}$/', $name) !== 1) {
                throw new FormSchemaException("{$subject} has an invalid webhook header name.");
            }
            $headerValue = trim((string) (is_scalar($value) ? $value : ''));
            // Header injection is impossible if the value can never contain a break.
            if (preg_match('/[\r\n]/', $headerValue) === 1) {
                throw new FormSchemaException("{$subject} webhook header [{$name}] may not contain line breaks.");
            }
            if (in_array(strtolower($name), ['host', 'content-length', 'transfer-encoding'], true)) {
                continue;
            }
            $headers[$name] = mb_substr($headerValue, 0, 500);
        }

        return [
            'url' => $url ?? '',
            'method' => $method,
            'headers' => $headers,
            'signing_secret' => self::text($config['signing_secret'] ?? null, 200),
            'timeout_ms' => self::int($config['timeout_ms'] ?? null, 1000, 30000, 'Webhook timeout') ?? 10000,
        ];
    }

    private static function text(mixed $value, int $maxLength): ?string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';

        return $text === '' ? null : mb_substr($text, 0, $maxLength);
    }

    private static function int(mixed $value, int $min, int $max, string $subject): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            throw new FormSchemaException("{$subject} must be a number.");
        }
        $number = (int) $value;
        if ($number < $min || $number > $max) {
            throw new FormSchemaException("{$subject} must be between {$min} and {$max}.");
        }

        return $number;
    }
}

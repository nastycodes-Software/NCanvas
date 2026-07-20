<?php

declare(strict_types=1);

namespace NCanvas\Framework\Standalone;

/**
 * The e-mail template language: tokens, and nothing else.
 *
 * A form author writes the body of the mail their form sends. That body has to
 * be able to contain the answers, which means it has to be able to contain
 * *something the author writes that the server resolves* — and every general
 * way of doing that is a way of executing code on somebody else's webspace.
 * So this is not a template engine. It substitutes a closed set of named
 * tokens and does nothing else: no expressions, no conditionals, no loops, no
 * includes, no filters, no property access. There is nothing to escape out of
 * because there is nothing to escape into.
 *
 * ```
 * {{field.email}}          one answer
 * {{form.name}}            what the form is called
 * {{submission.id}}        the stored submission
 * {{all_fields}}           every answer, laid out
 * {{all_fields_table}}     every answer, as a table
 * ```
 *
 * Every value substituted into an HTML template is HTML-escaped, without
 * exception and with no way for an author to ask for otherwise: the values come
 * from a stranger on the internet and the mail is read by the site's owner.
 * Values substituted into a header are stripped of everything a header cannot
 * carry, which is what makes CR/LF injection structurally impossible rather
 * than merely checked for.
 *
 * The same class runs in NCanvas (for the editor's preview and test message)
 * and on the deployed webspace, so what an author previews is what a visitor's
 * submission produces.
 */
final class MailTemplate
{
    /** Substituted, escaped for a HTML document. */
    public const HTML = 'html';

    /** Substituted verbatim, into a text/plain body. */
    public const TEXT = 'text';

    /** Substituted onto one line, with everything a header cannot carry removed. */
    public const HEADER = 'header';

    /** Tokens that are not `field.*` and resolve from the submission's context. */
    public const META_TOKENS = [
        'form.id',
        'form.name',
        'submission.id',
        'submission.created_at',
        'all_fields',
        'all_fields_table',
    ];

    /** How long a rendered header may be before it is truncated. */
    private const MAX_HEADER_LENGTH = 998;

    /**
     * Resolve every token in a template.
     *
     * @param array<string, mixed> $context {
     *     fields: list<array{key: string, label: string, value: mixed}>,
     *     form: array{id: string, name: string},
     *     submission: array{id: string, created_at: string},
     * }
     */
    public static function render(string $template, array $context, string $mode = self::TEXT): string
    {
        $resolved = (string) preg_replace_callback(
            '~\{\{\s*([A-Za-z0-9_.]+)\s*\}\}~',
            static fn (array $match): string => self::resolve($match[1], $context, $mode),
            $template,
        );

        return $mode === self::HEADER ? self::headerSafe($resolved) : $resolved;
    }

    /**
     * The one answer a token names, as a plain string, or null when the form has
     * no such field or the visitor left it empty.
     *
     * Used where a value has to be *a value* rather than text in a body: the
     * address a Reply-To resolves to, for instance, which is then validated as
     * an address before it becomes a header.
     *
     * @param array<string, mixed> $context
     */
    public static function fieldValue(string $key, array $context): ?string
    {
        foreach (self::fields($context) as $field) {
            if (($field['key'] ?? null) === $key) {
                $value = self::flatten($field['value'] ?? null);

                return $value === '' ? null : $value;
            }
        }

        return null;
    }

    /**
     * The tokens this form offers an author, in the order a menu should list
     * them: its own fields first, then the metadata that is true of any form.
     *
     * @param list<array{key: string, label: string}> $fields
     * @return list<array{token: string, label: string, group: string}>
     */
    public static function catalog(array $fields): array
    {
        $catalog = [];
        foreach ($fields as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $catalog[] = [
                'token' => '{{field.' . $key . '}}',
                'label' => (string) ($field['label'] ?? $key),
                'group' => 'fields',
            ];
        }

        foreach ([
            'all_fields' => 'All fields',
            'all_fields_table' => 'All fields (table)',
            'form.name' => 'Form name',
            'form.id' => 'Form ID',
            'submission.id' => 'Submission ID',
            'submission.created_at' => 'Submitted at',
        ] as $token => $label) {
            $catalog[] = ['token' => '{{' . $token . '}}', 'label' => $label, 'group' => 'meta'];
        }

        return $catalog;
    }

    /**
     * Tokens in this template that nothing will ever resolve.
     *
     * A typo in a token is invisible at authoring time and produces a blank in
     * a mail nobody re-reads, so the editor says so instead.
     *
     * @param list<string> $fieldKeys
     * @return list<string>
     */
    public static function unknownTokens(string $template, array $fieldKeys): array
    {
        preg_match_all('~\{\{\s*([A-Za-z0-9_.]+)\s*\}\}~', $template, $matches);

        $unknown = [];
        foreach ($matches[1] ?? [] as $name) {
            if (in_array($name, self::META_TOKENS, true)) {
                continue;
            }
            if (str_starts_with($name, 'field.') && in_array(substr($name, 6), $fieldKeys, true)) {
                continue;
            }
            $unknown[] = '{{' . $name . '}}';
        }

        return array_values(array_unique($unknown));
    }

    /**
     * A readable text body for a template that only exists as HTML.
     *
     * Not a HTML parser and not trying to be: the HTML here was rendered from a
     * template a moment ago, its values are already escaped, and all this has to
     * do is produce something legible in a mail client that refuses to show the
     * other half. Block boundaries become line breaks, tags go, entities come
     * back, and runs of blank lines collapse.
     */
    public static function htmlToText(string $html): string
    {
        $text = (string) preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', $html);
        $text = (string) preg_replace('~<(br)\s*/?>~i', "\n", $text);
        $text = (string) preg_replace('~</(p|div|tr|li|h[1-6]|table|blockquote)\s*>~i', "\n", $text);
        $text = (string) preg_replace('~</t[dh]\s*>~i', "\t", $text);
        $text = (string) preg_replace('~<[^>]+>~', '', $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('~[ \t]+\n~', "\n", $text);
        $text = (string) preg_replace('~\n{3,}~', "\n\n", $text);

        return trim($text) . "\n";
    }

    /**
     * Everything a header must not carry, gone.
     *
     * The CR and LF are the injection; the rest are control characters that no
     * header needs and some agents mishandle. Removing rather than rejecting is
     * deliberate here — this is the last line, applied to text an author wrote,
     * and the callers that handle *addresses* reject instead.
     */
    public static function headerSafe(string $value): string
    {
        $clean = (string) preg_replace('~[\x00-\x1F\x7F]+~u', ' ', $value);
        $clean = trim((string) preg_replace('~\s{2,}~u', ' ', $clean));

        return mb_substr($clean, 0, self::MAX_HEADER_LENGTH);
    }

    // ── Resolution ─────────────────────────────────────────────

    /** @param array<string, mixed> $context */
    private static function resolve(string $name, array $context, string $mode): string
    {
        if (str_starts_with($name, 'field.')) {
            return self::escape(self::fieldValue(substr($name, 6), $context) ?? '', $mode);
        }

        return match ($name) {
            'form.id' => self::escape((string) (self::section($context, 'form')['id'] ?? ''), $mode),
            'form.name' => self::escape((string) (self::section($context, 'form')['name'] ?? ''), $mode),
            'submission.id' => self::escape((string) (self::section($context, 'submission')['id'] ?? ''), $mode),
            'submission.created_at' => self::escape((string) (self::section($context, 'submission')['created_at'] ?? ''), $mode),
            'all_fields' => self::allFields($context, $mode, false),
            'all_fields_table' => self::allFields($context, $mode, true),
            // An unknown token resolves to nothing rather than to itself: a mail
            // that shows a visitor's answer is the point, and a mail that shows
            // `{{field.naem}}` to a customer is worse than one that shows a gap.
            default => '',
        };
    }

    /** @param array<string, mixed> $context */
    private static function allFields(array $context, string $mode, bool $table): string
    {
        $fields = self::fields($context);
        if ($fields === []) {
            return '';
        }

        if ($mode !== self::HTML) {
            $lines = [];
            foreach ($fields as $field) {
                $label = self::headerSafe((string) ($field['label'] ?? $field['key'] ?? ''));
                $value = self::flatten($field['value'] ?? null);
                $lines[] = $table ? $label . ': ' . str_replace("\n", ' ', $value) : $label . ":\n" . $value;
            }

            return implode($table ? "\n" : "\n\n", $lines);
        }

        $rows = '';
        foreach ($fields as $field) {
            $label = self::escape((string) ($field['label'] ?? $field['key'] ?? ''), self::HTML);
            $value = nl2br(self::escape(self::flatten($field['value'] ?? null), self::HTML));
            $rows .= $table
                ? '<tr><th align="left" valign="top" style="padding:6px 16px 6px 0;font:600 13px/1.5 system-ui,sans-serif;color:#475569;max-width:200px;">'
                    . $label . '</th>'
                    . '<td valign="top" style="padding:6px 0;font:400 13px/1.5 system-ui,sans-serif;color:#0f172a;">' . $value . '</td></tr>'
                : '<p style="margin:0 0 12px;font:400 13px/1.5 system-ui,sans-serif;color:#0f172a;">'
                    . '<strong style="color:#475569;">' . $label . '</strong><br>' . $value . '</p>';
        }

        return $table
            ? '<table cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">' . $rows . '</table>'
            : $rows;
    }

    /**
     * @param array<string, mixed> $context
     * @return list<array<string, mixed>>
     */
    private static function fields(array $context): array
    {
        $fields = $context['fields'] ?? [];

        return is_array($fields) ? array_values(array_filter($fields, 'is_array')) : [];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private static function section(array $context, string $key): array
    {
        $section = $context[$key] ?? [];

        return is_array($section) ? $section : [];
    }

    /** A value of any shape, as one string a person can read. */
    private static function flatten(mixed $value): string
    {
        if (is_array($value)) {
            return implode(', ', array_map(static fn (mixed $item): string => self::flatten($item), $value));
        }
        if (is_bool($value)) {
            return \NCanvas\t($value ? 'web.forms.mail.yes' : 'web.forms.mail.no');
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function escape(string $value, string $mode): string
    {
        return match ($mode) {
            self::HTML => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8'),
            self::HEADER => self::headerSafe($value),
            default => $value,
        };
    }
}

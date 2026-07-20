<?php

declare(strict_types=1);

namespace NCanvas\Framework\Standalone;

/**
 * One configured "send an e-mail" action, turned into a message.
 *
 * This is the part of mail delivery that decides *what is sent to whom*, kept
 * apart from the part that opens a socket. It answers one question — given this
 * action's configuration and these answers, what message does that make? — and
 * it answers it without a transport, which is why the editor's preview can use
 * it and get exactly what the deployed site will send.
 *
 * The rule that shapes everything here:
 *
 * > **No address ever comes from the request.**
 *
 * `to`, `cc`, `bcc` and `from` are read from the configuration NCanvas
 * exported into the private runtime root. A recipient may be written as a
 * *field reference* — a contact form that confirms receipt to the person who
 * wrote in has to be able to say so — but only for a field NCanvas marked as
 * an address field when it exported the form, and the value that comes back is
 * validated as an address before it is allowed to be one. A submission that
 * invents `recipient=attacker@example.com` is submitting a field the form does
 * not have; a submission that puts a newline in its e-mail field fails
 * validation and no message is composed at all.
 */
final class MailAction
{
    /** A recipient written into the configuration by the site's author. */
    public const ADDRESS = 'address';

    /** A recipient read from an address field of this form. */
    public const FIELD = 'field';

    /** No more than this many resolved addresses per header, whatever the config says. */
    private const MAX_PER_HEADER = 25;

    /**
     * The message this action makes for these answers.
     *
     * @param array<string, mixed> $action the exported action configuration
     * @param array<string, mixed> $context the rendering context {@see MailTemplate::render()}
     * @param array<string, mixed> $defaults the webspace's sender defaults
     * @return array{
     *     ok: bool,
     *     reason: ?string,
     *     to: list<string>, cc: list<string>, bcc: list<string>,
     *     from: string, from_name: string, reply_to: ?string,
     *     subject: string, html: ?string, text: string,
     *     attach_uploads: bool
     * }
     */
    public static function compose(array $action, array $context, array $defaults = []): array
    {
        $to = self::resolveList($action['to'] ?? [], $context);
        $cc = self::resolveList($action['cc'] ?? [], $context);
        $bcc = self::resolveList($action['bcc'] ?? [], $context);

        // A message with nobody to receive it is not a failure worth reporting
        // as one: a confirmation addressed to an optional e-mail field simply
        // has no recipient when the visitor left that field empty.
        if ($to === [] && $cc === [] && $bcc === []) {
            return self::empty('no_recipient');
        }

        $from = self::address((string) ($action['from_address'] ?? ''))
            ?? self::address((string) ($defaults['from'] ?? ''))
            ?? null;
        if ($from === null) {
            return self::empty('no_sender');
        }

        $fromName = MailTemplate::render(
            (string) ($action['from_name'] ?? '') !== '' ? (string) $action['from_name'] : (string) ($defaults['from_name'] ?? ''),
            $context,
            MailTemplate::HEADER,
        );

        $replyTo = null;
        $replyConfig = $action['reply_to'] ?? null;
        if (is_array($replyConfig)) {
            $resolved = self::resolveList([$replyConfig], $context);
            $replyTo = $resolved[0] ?? null;
            // A configured Reply-To that resolves to nothing is not an error —
            // the field it names may simply be empty — but a configured
            // Reply-To that resolves to something *invalid* means the visitor
            // put something in an address field that is not an address, and the
            // right answer is to send the mail without the header rather than
            // to fail delivery or to trust the value.
        }

        $subject = MailTemplate::render((string) ($action['subject'] ?? ''), $context, MailTemplate::HEADER);
        if ($subject === '') {
            $subject = 'New form submission';
        }

        $htmlTemplate = trim((string) ($action['html_template'] ?? ''));
        $textTemplate = trim((string) ($action['text_template'] ?? ''));

        $html = $htmlTemplate === '' ? null : MailTemplate::render($htmlTemplate, $context, MailTemplate::HTML);

        if ($textTemplate !== '') {
            $text = MailTemplate::render($textTemplate, $context, MailTemplate::TEXT);
        } elseif ($html !== null) {
            // Never HTML alone: a mail client that shows the text part — or a
            // reader who has chosen to — gets something legible rather than
            // markup or nothing.
            $text = MailTemplate::htmlToText($html);
        } else {
            $text = MailTemplate::render('{{all_fields}}', $context, MailTemplate::TEXT);
        }

        return [
            'ok' => true,
            'reason' => null,
            'to' => $to,
            'cc' => $cc,
            'bcc' => $bcc,
            'from' => $from,
            'from_name' => $fromName,
            'reply_to' => $replyTo,
            'subject' => $subject,
            'html' => $html,
            'text' => $text === '' ? ' ' : $text,
            'attach_uploads' => ($action['attach_uploads'] ?? false) === true,
        ];
    }

    /**
     * The context a template and its recipients resolve against.
     *
     * @param array<string, mixed> $form the exported form definition
     * @param array<string, mixed> $values the validated answers
     * @return array<string, mixed>
     */
    public static function context(array $form, array $values, string $submissionId, ?string $createdAt = null): array
    {
        $fields = [];
        foreach ((array) ($form['fields'] ?? []) as $field) {
            if (!is_array($field) || !is_string($field['key'] ?? null)) {
                continue;
            }
            $key = $field['key'];
            if (!array_key_exists($key, $values)) {
                continue;
            }
            $fields[] = [
                'key' => $key,
                'label' => (string) ($field['label'] ?? $key),
                'type' => (string) ($field['type'] ?? 'text'),
                'value' => $values[$key],
            ];
        }

        return [
            'fields' => $fields,
            'form' => ['id' => (string) ($form['id'] ?? ''), 'name' => (string) ($form['name'] ?? '')],
            'submission' => ['id' => $submissionId, 'created_at' => self::readableTime($createdAt)],
        ];
    }

    /**
     * A timestamp a person reads, not one a machine parses.
     *
     * The submission row keeps ISO-8601, because that is what a database column
     * is for. `2026-09-07T00:07:14+00:00` in the body of an e-mail to a
     * restaurant is not an improvement on "07.09.2026 00:07 UTC" — it is the
     * storage format leaking into the product.
     */
    private static function readableTime(?string $createdAt): string
    {
        if ($createdAt === null || $createdAt === '') {
            return gmdate('Y-m-d H:i') . ' UTC';
        }
        $timestamp = strtotime($createdAt);

        return $timestamp === false ? $createdAt : gmdate('Y-m-d H:i', $timestamp) . ' UTC';
    }

    /**
     * The addresses one configured header resolves to.
     *
     * @param mixed $entries list of {kind, value} as exported
     * @param array<string, mixed> $context
     * @return list<string>
     */
    private static function resolveList(mixed $entries, array $context): array
    {
        $addresses = [];

        foreach (is_array($entries) ? $entries : [] as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $kind = (string) ($entry['kind'] ?? self::ADDRESS);
            $value = (string) ($entry['value'] ?? '');

            if ($kind === self::FIELD) {
                // Only a field the export marked as usable, which NCanvas only
                // does for fields typed as an e-mail address. Anything else is
                // configuration this runtime refuses to honour, whatever the
                // file says.
                if (($entry['allowed'] ?? false) !== true) {
                    continue;
                }
                $resolved = MailTemplate::fieldValue($value, $context);
                if ($resolved === null) {
                    continue;
                }
                $value = $resolved;
            }

            $address = self::address($value);
            if ($address !== null) {
                $addresses[] = $address;
            }
        }

        return array_slice(array_values(array_unique($addresses)), 0, self::MAX_PER_HEADER);
    }

    /**
     * A string, if and only if it is an address that can safely be a header.
     *
     * `FILTER_VALIDATE_EMAIL` already rejects a value containing CR or LF, but
     * the check is written out rather than relied upon: this is the boundary
     * where a visitor's text would become a mail header, and it should be
     * obvious in the code that nothing crosses it that could carry one.
     */
    public static function address(string $value): ?string
    {
        $candidate = trim($value);
        if ($candidate === '' || strlen($candidate) > 254) {
            return null;
        }
        if (preg_match('~[\x00-\x1F\x7F]~', $candidate) === 1) {
            return null;
        }

        return filter_var($candidate, FILTER_VALIDATE_EMAIL) === false ? null : $candidate;
    }

    /**
     * @return array{ok: bool, reason: ?string, to: list<string>, cc: list<string>, bcc: list<string>, from: string, from_name: string, reply_to: ?string, subject: string, html: ?string, text: string, attach_uploads: bool}
     */
    private static function empty(string $reason): array
    {
        return [
            'ok' => false, 'reason' => $reason,
            'to' => [], 'cc' => [], 'bcc' => [],
            'from' => '', 'from_name' => '', 'reply_to' => null,
            'subject' => '', 'html' => null, 'text' => '', 'attach_uploads' => false,
        ];
    }
}

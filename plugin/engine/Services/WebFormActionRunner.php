<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Actions\Security\UrlGuard;
use NCanvas\Engine\Domain\WebForm;
use NCanvas\Engine\Domain\WebFormSubmission;
use NCanvas\Engine\Forms\FormAction;
use NCanvas\Engine\Forms\FormActionSkipped;

/**
 * Runs the configured actions after a submission has been accepted.
 *
 * Every action reports a deterministic result — ok, failed or skipped — and the
 * results are stored on the submission so a failed notification is visible in
 * NCanvas rather than lost. An action marked "fail" aborts the chain and the
 * visitor is told the submission could not be completed; an action marked
 * "continue" records its error and lets the rest run.
 *
 * Storing the submission is itself an action, which is why it is ordered with
 * the others rather than hidden in the pipeline.
 *
 * A notification reaches only people who may read the form's workspace: a
 * `user:<id>` or an account's address is skipped unless that account can see
 * the workspace, and `role:<name>` means the holders of that role who are
 * members of it — never every holder on the installation. The workspace is
 * the one the stored submission belongs to, so a form that changed workspace
 * notifies its new one.
 */
final class WebFormActionRunner
{
    public function __construct(
        private readonly WebFormMailService $mail,
        // A form author cannot aim anonymous submissions at the server's own network.
        private readonly UrlGuard $urlGuard,
    ) {
    }

    /**
     * @param callable(WebForm, WebFormSubmission): WebFormSubmission $persist stores the submission
     * @return array{submission: WebFormSubmission, results: list<array<string, mixed>>, ok: bool, failure: ?string}
     */
    public function run(WebForm $form, WebFormSubmission $submission, callable $persist): array
    {
        $results = [];
        $stored = null;
        $failure = null;

        foreach ($form->actions as $action) {
            if (!$action->enabled) {
                $results[] = $this->result($action, 'skipped', 'Disabled.');
                continue;
            }

            $started = microtime(true);
            try {
                $detail = match ($action->type) {
                    FormAction::TYPE_STORE => (function () use (&$stored, $persist, $form, $submission): string {
                        $stored = $persist($form, $submission);

                        return \NCanvas\t('web.forms.result.stored');
                    })(),
                    FormAction::TYPE_EMAIL => $this->email($action, $form, $stored ?? $submission),
                    FormAction::TYPE_NOTIFY => $this->notify($action, $form, $stored ?? $submission),
                    FormAction::TYPE_WEBHOOK => $this->webhook($action, $form, $stored ?? $submission),
                    default => 'Unsupported action type.',
                };
                $results[] = $this->result($action, 'ok', $detail, $started);
            } catch (FormActionSkipped $skipped) {
                $results[] = $this->result($action, 'skipped', $skipped->getMessage(), $started);
            } catch (\Throwable $e) {
                \NCanvas\log('Form action ' . $action->type . ' of ' . $form->id . ' failed: ' . $e->getMessage());
                $results[] = $this->result($action, 'failed', $e->getMessage(), $started);
                if ($action->isBlocking()) {
                    $failure = $action->type === FormAction::TYPE_STORE
                        ? \NCanvas\t('web.forms.submit.not_saved')
                        : \NCanvas\t('web.forms.submit.action_failed');
                    break;
                }
            }
        }

        return [
            'submission' => $stored ?? $submission,
            'results' => $results,
            'ok' => $failure === null,
            'failure' => $failure,
        ];
    }

    // ── Action implementations ─────────────────────────────────

    private function notify(FormAction $action, WebForm $form, WebFormSubmission $submission): string
    {
        $config = $action->config;
        $body = $this->summary($form, $submission, (bool) ($config['include_values'] ?? true));
        $target = (string) $config['target'];
        if ($config['channel'] === 'log') {
            \NCanvas\log($form->identifier . ' ' . $submission->id . "\n" . $body);

            return 'Written to the log.';
        }

        $users = match (true) {
            str_starts_with($target, 'role:') => get_users(['role' => substr($target, 5)]),
            str_starts_with($target, 'user:') => array_filter([get_user_by('id', (int) substr($target, 5))]),
            default => array_filter([get_user_by('email', $target)]),
        };
        // Only people who may read submissions are sent their content.
        $users = array_filter($users, static fn (\WP_User $user): bool => user_can($user, \NCanvas\Permissions::capability('web.submissions.view')));
        if ($users === []) {
            throw new FormActionSkipped(sprintf('Nobody matching %s may read submissions; nothing was sent.', $target));
        }
        $body .= "\n\n" . \NCanvas\Admin::url('/web/forms/' . $form->id . '/submissions');
        foreach ($users as $user) {
            if (!wp_mail($user->user_email, (string) ($config['subject'] ?? \NCanvas\t('web.forms.mail.notify')), $body)) {
                throw new \RuntimeException('WordPress could not send the notification.');
            }
        }

        return \NCanvas\t('web.forms.result.notified', ['count' => count($users)]);
    }

    /**
     * The same e-mail a deployed site would send, sent from here.
     *
     * A form has one e-mail configuration, and it means the same thing wherever
     * the form is served from — that is the whole point of putting it on the
     * form rather than on the server. When NCanvas itself serves the page,
     * NCanvas composes the message with the deployed runtime's own composer
     * and sends it over the webspace's transport; when the site has been
     * deployed, the customer's server does exactly the same thing with exactly
     * the same code and NCanvas is not involved.
     *
     * A form with no webspace to borrow a transport from reports that plainly.
     * It never loses the submission: e-mail actions are non-blocking by
     * construction, so a failure here is recorded against the submission and
     * the visitor is still told their request arrived.
     */
    private function email(FormAction $action, WebForm $form, WebFormSubmission $submission): string
    {
        return $this->mail->deliver($action, $form, $submission);
    }

    private function webhook(FormAction $action, WebForm $form, WebFormSubmission $submission): string
    {
        $config = $action->config;
        $payload = json_encode([
            'form' => ['id' => $form->id, 'identifier' => $form->identifier, 'name' => $form->name],
            'submission' => [
                'id' => $submission->id,
                'created_at' => $submission->createdAt,
                'website_id' => $submission->websiteId,
                'page_id' => $submission->pageId,
                'values' => $submission->values,
                'files' => array_map(
                    static fn (array $file): array => ['field' => $file['field'] ?? null, 'name' => $file['name'] ?? null, 'mime' => $file['mime'] ?? null, 'size' => $file['size'] ?? null],
                    $submission->files,
                ),
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';

        $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json', 'User-Agent' => 'NCanvas-Forms/1.0'];
        foreach ((array) ($config['headers'] ?? []) as $name => $value) {
            $headers[$name] = $value;
        }
        $secret = $config['signing_secret'] ?? null;
        if (is_string($secret) && $secret !== '') {
            $timestamp = (string) time();
            $headers['X-NCanvas-Timestamp'] = $timestamp;
            $headers['X-NCanvas-Signature'] = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        }

        // Resolved and checked once; the request is pinned to the approved
        // addresses, so the name is not looked up a second time.
        $url = (string) $config['url'];
        $target = $this->urlGuard->check($url);
        $status = $this->send($url, (string) $config['method'], $headers, $payload, (int) ($config['timeout_ms'] ?? 10000), $target);
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException(\NCanvas\t('web.forms.result.webhook_refused', ['status' => $status]));
        }

        return \NCanvas\t('web.forms.result.webhook_ok', ['status' => $status]);
    }

    /**
     * @param array<string, string> $headers
     * @param array{host: string, addresses: list<string>, port: int, scheme: string} $target what the URL guard approved
     */
    private function send(string $url, string $method, array $headers, string $body, int $timeoutMs, array $target): int
    {
        // Only cURL can be told which address to connect to.
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Webhook delivery requires the PHP curl extension.');
        }
        $pin = static function (\CurlHandle $handle) use ($target): void {
            // The name was resolved and approved above; it is not looked up a second time.
            curl_setopt($handle, CURLOPT_RESOLVE, [$target['host'] . ':' . $target['port'] . ':' . implode(',', $target['addresses'])]); // phpcs:ignore WordPress.WP.AlternativeFunctions -- http_api_curl is WordPress' hook for this; its HTTP API has no such option.
        };
        add_action('http_api_curl', $pin);
        try {
            $response = wp_remote_request($url, [
                'method' => $method,
                'headers' => $headers,
                'body' => $body,
                'timeout' => $timeoutMs / 1000,
                // A webhook that redirects could be pointed somewhere the author never approved.
                'redirection' => 0,
            ]);
        } finally {
            remove_action('http_api_curl', $pin);
        }
        if (is_wp_error($response)) {
            throw new \RuntimeException(\NCanvas\t('web.forms.result.webhook_down', ['error' => $response->get_error_message()]));
        }

        return (int) wp_remote_retrieve_response_code($response);
    }

    private function summary(WebForm $form, WebFormSubmission $submission, bool $includeValues): string
    {
        $lines = [\NCanvas\t('web.forms.result.summary', ['form' => $form->name])];
        if ($includeValues) {
            foreach ($submission->present($form->schema)['entries'] as $entry) {
                $lines[] = $entry['label'] . ': ' . $entry['display'];
            }
        }

        return implode("\n", $lines);
    }

    /** @return array<string, mixed> */
    private function result(FormAction $action, string $status, string $detail, ?float $started = null): array
    {
        return [
            'action_id' => $action->id,
            'type' => $action->type,
            'label' => $action->label,
            'status' => $status,
            'detail' => mb_substr($detail, 0, 500),
            'duration_ms' => $started === null ? 0 : (int) round((microtime(true) - $started) * 1000),
            'at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
        ];
    }
}

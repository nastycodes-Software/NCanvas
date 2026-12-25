<?php

/**
 * Self-check inside a WordPress test site with NCanvas active. It removes what it creates.
 *
 *   wp eval-file tests/check.php
 */

use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Repositories\WebPageDocumentRepositoryContract;
use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Core\Database\DatabaseException;
use NCanvas\Pages;
use NCanvas\PageSync;
use NCanvas\Permissions;

$failed = 0;
$check = static function (string $what, mixed $expected, mixed $actual) use (&$failed): void {
    if ($expected !== $actual) {
        $failed++;
        echo "FAILED  {$what}\n  expected ", var_export($expected, true), "\n  got      ", var_export($actual, true), "\n";
    }
};
$api = static function (string $method, string $path, ?array $body = null): \WP_REST_Response {
    $request = new WP_REST_Request($method, '/ncanvas/v1' . $path);
    $request->set_header('Content-Type', 'application/json');
    $request->set_body((string) wp_json_encode($body ?? new stdClass()));

    return rest_do_request($request);
};
$config = static fn (): array => (new ReflectionMethod(NCanvas\Admin::class, 'config'))->invoke(null);
$posts = $users = $formIds = $components = [];
$page = static function (array $fields) use (&$posts): WP_Post {
    $posts[] = $id = wp_insert_post(wp_slash($fields + ['post_type' => 'page', 'post_status' => 'draft']), true);

    return get_post($id);
};
$admin = get_users(['role' => 'administrator', 'number' => 1])[0]->ID;
wp_set_current_user($admin);

// New versions from GitHub, whose answers are made up here.
$latest = static function (string $releases, string $header = " * Requires at least: 6.9\n * Requires PHP:      8.4\n", string $file = ''): mixed {
    $answer = static fn ($response, $arguments, string $url): array => ['response' => ['code' => 200], 'body' => str_starts_with($url, 'https://github.com/') ? $releases : $header];
    add_filter('pre_http_request', $answer, 10, 3);
    $update = apply_filters('update_plugins_github.com', false, [], $file ?: plugin_basename(NCANVAS_FILE), []);
    remove_filter('pre_http_request', $answer);

    return $update;
};
$release = '<link href="https://github.com/nastycodes-Software/NCanvas/releases/tag/v9.1.0"/><link href="https://github.com/nastycodes-Software/NCanvas/releases/tag/v9.0.0"/>';
$update = $latest($release);
$check('newest release', ['9.1.0', '6.9', '8.4'], [$update['version'] ?? null, $update['requires'] ?? null, $update['requires_php'] ?? null]);
$check('an update never replaces source code', is_link(WP_PLUGIN_DIR . '/' . dirname(plugin_basename(NCANVAS_FILE))) ? '' : 'https://github.com/nastycodes-Software/NCanvas/releases/download/v9.1.0/ncanvas-9.1.0.zip', $update['package'] ?? null);
$check('updates of other plugins', false, $latest($release, file: 'other/other.php'));
$check('a release without requirements', false, $latest($release, 'no header'));
foreach (['', '<feed></feed>', '<link href="https://github.com/nastycodes-Software/NCanvas/releases/tag/v1/../../x"/>'] as $answer) {
    $check("unusable answer of GitHub: {$answer}", false, $latest($answer));
}

try {
    // Database adapter: values are data, whatever they look like.
    global $wpdb;
    $pdo = NCanvas\make(Connection::class);
    $nasty = "a' OR 1=1 -- :b ? web_pages \\ %s";
    $row = $pdo->prepare('SELECT :a AS a, :b AS b');
    $row->execute(['a' => $nasty, 'b' => null]);
    $check('named values', ['a' => $nasty, 'b' => null], $row->fetch(Connection::FETCH_ASSOC));
    $row = $pdo->prepare("SELECT ? AS a, 'web_x ?' AS b");
    $row->execute([$nasty]);
    $check('positional values and quoted text', ['a' => $nasty, 'b' => 'web_x ?'], $row->fetch(Connection::FETCH_ASSOC));

    $row = $pdo->query('SELECT 7 AS i, 1.5e0 AS f, NULL AS n, 1 AS i');
    $check('numbers keep their type, twin columns too', ['i' => 1, 'f' => 1.5, 'n' => null], $row->fetch());
    $website = "UPDATE web_websites SET name = name WHERE id = 'site'";
    $check('rows are matched, not changed', 1, $pdo->query($website)->rowCount());
    $state = '';
    try {
        $pdo->query("INSERT INTO web_websites SELECT * FROM web_websites WHERE id = 'site'");
    } catch (DatabaseException $e) {
        $state = $e->state;
    }
    $check('a taken key is told apart', '23000', $state);
    $pdo->beginTransaction();
    $pdo->query("UPDATE web_websites SET name = 'ünï 😀 100%' WHERE id = 'site'");
    $check('text survives', 'ünï 😀 100%', $pdo->query("SELECT name FROM web_websites WHERE id = 'site'")->fetchColumn());
    $pdo->rollBack();
    $check('roll back', false, $pdo->query("SELECT name FROM web_websites WHERE id = 'site'")->fetchColumn() === 'ünï 😀 100%');

    // A WordPress page becomes a builder page and goes back unchanged.
    $original = "<!-- wp:paragraph -->\n<p>C:\\\\new &amp; \"quoted\"</p>\n<!-- /wp:paragraph -->";
    $post = $page(['post_title' => 'NCanvas check', 'post_name' => 'ncanvas-check', 'post_content' => $original]);
    $pageId = PageSync::adopt($post);
    $check('path of a draft', '/ncanvas-check', Pages::path($post));
    $check('publish', 200, $api('POST', "/websites/site/pages/{$pageId}/publish")->get_status());
    $check('post is published too', 'publish', get_post_status($post->ID));
    $published = get_post($post->ID)->post_content;
    $check('content stays readable', true, str_contains($published, 'quoted'));

    // A copy takes the design along, with node ids of its own.
    $copy = $page(['post_title' => 'NCanvas copy', 'post_content' => $published]);
    $copyId = Pages::pageId($copy->ID);
    $check('copy is a builder page', true, $copyId !== null && $copyId !== $pageId);
    $children = static fn (string $id): array => NCanvas\make(WebPageDocumentRepositoryContract::class)->findByPage($id)['document']['root']['children'];
    if ($copyId !== null) {
        $check('copy has the same sections', array_column($children($pageId), 'type'), array_column($children($copyId), 'type'));
        $check('copy has its own ids', [], array_intersect(array_column($children($pageId), 'id'), array_column($children($copyId), 'id')));
        $check('path without a stored name', '/ncanvas-copy', Pages::path($copy));
    }

    PageSync::release(get_post($post->ID));
    $check('original content is back', $original, get_post($post->ID)->post_content);
    $check('released page has left the builder', null, Pages::pageId($post->ID));

    // Menus: an address WordPress would drop is refused, umlauts survive in the identifier.
    $menu = $api('POST', '/websites/site/menus', ['name' => 'NCanvas Größe'])->get_data()->data->menu;
    $check('identifier with umlauts', 'ncanvas-groesse', $menu->identifier);
    foreach (['javascript:alert(1)' => 422, '#kontakt' => 201, 'mailto:a@example.org' => 201] as $url => $status) {
        $check("menu address {$url}", $status, $api('POST', "/websites/site/menus/{$menu->id}/items", ['label' => 'x', 'url' => $url])->get_status());
    }
    $check('delete menu', 200, $api('DELETE', "/websites/site/menus/{$menu->id}")->get_status());

    // The AI is not asked here. What it may answer, and who may ask it, is checked instead.
    $plan = ['type' => 'object', 'properties' => ['section' => ['type' => 'string', 'enum' => ['s1']]], 'required' => ['section'], 'additionalProperties' => false];
    $check('answer of the AI', ['section' => 's1'], NCanvas\Ai::read("```json\n{\"section\": \"s1\"}\n```", $plan));
    foreach (['a section that does not exist' => '{"section": "s2"}', 'something extra' => '{"section": "s1", "script": "x"}', 'half an answer' => '{"section": "s'] as $name => $text) {
        $check("AI: {$name}", true, is_wp_error(NCanvas\Ai::read($text, $plan)));
    }
    $check('AI: no wish', 422, $api('POST', '/ai/page', ['wish' => ' ', 'components' => [['id' => 'x', 'name' => 'X']]])->get_status());
    $check('AI: no texts', 422, $api('POST', '/ai/texts', ['brief' => 'x', 'fields' => []])->get_status());
    $users[] = $editor = wp_insert_user(['user_login' => 'ncanvas-check-ai', 'user_pass' => wp_generate_password(), 'role' => 'editor']);
    foreach ([[$editor, '/ai/page', [403]], [$editor, '/ai/texts', [422]], [0, '/ai/page', [401, 403]], [0, '/ai/texts', [401, 403]]] as [$user, $path, $expected]) {
        wp_set_current_user($user);
        $check("AI: user {$user} at {$path}", true, in_array($api('POST', $path)->get_status(), $expected, true));
    }
    wp_set_current_user($admin);

    // A new form speaks the language of the website, whoever creates it.
    $language = NCanvas\make(NCanvas\Engine\Repositories\WebsiteRepositoryContract::class)->findById(NCanvas\WEBSITE)->defaultLanguage;
    $form = $api('POST', '/forms', ['name' => 'NCanvas check', 'website_id' => 'site'])->get_data()->data->form;
    $check('button of a new form', NCanvas\t('web.forms.default.submit', locale: $language), $form->settings->submit_label);
    $formIds[] = $form->id;
    $check('delete form', 200, $api('DELETE', "/forms/{$form->id}")->get_status());

    // What a visitor is told when the server refuses an answer, in the language of the page.
    $schema = NCanvas\Engine\Forms\FormSchema::fromArray(['version' => 1, 'steps' => [['id' => 's', 'key' => 's', 'title' => 'S', 'fields' => [
        ['id' => 'a', 'key' => 'mail', 'type' => 'email', 'label' => 'E-Mail'],
        ['id' => 'b', 'key' => 'tag', 'type' => 'date', 'label' => 'Tag', 'validation' => ['min' => 'today']],
    ]]]]);
    $german = static fn (): string => 'de_DE';
    add_filter('determine_locale', $german);
    $errors = NCanvas\Engine\Forms\FormValidator::validate($schema, ['mail' => 'x', 'tag' => '2020-01-01'], [])->errors;
    remove_filter('determine_locale', $german);
    $check('refused address', ['Bitte geben Sie bei „E-Mail“ eine gültige E-Mail-Adresse an.'], $errors['mail'] ?? null);
    $check('refused date', ['„Tag“ darf nicht vor ' . date('Y-m-d') . ' liegen.'], $errors['tag'] ?? null);

    // Spam protection: every setting of the studio changes what the server does.
    $form = $api('POST', '/forms', ['name' => 'NCanvas check', 'website_id' => 'site', 'blueprint' => 'enquiry'])->get_data()->data->form;
    $formIds[] = $form->id;
    $service = NCanvas\make(NCanvas\Engine\Services\WebFormSubmissionService::class);
    $forms = NCanvas\make(NCanvas\Engine\Repositories\WebFormRepositoryContract::class);
    $revision = $form->revision;
    $secure = static function (array $security) use ($api, $form, &$revision, $check): void {
        $answer = $api('PUT', "/forms/{$form->id}/definition", ['schema' => $form->schema, 'actions' => $form->actions, 'expected_revision' => $revision, 'settings' => ['security' => $security + ['level' => 'custom', 'min_submit_seconds' => 0, 'duplicate_window_seconds' => 0, 'rate_limit' => ['max' => 500]]]]);
        $check('save protection', 200, $answer->get_status());
        $revision = $answer->get_data()->data->form->revision;
    };
    $ticket = static function () use ($service, $forms, $form): array {
        $ticket = $service->ticket($forms->findById($form->id));
        for ($pow = 0; !NCanvas\Framework\Standalone\Challenge::solved($ticket['nonce'], (string) $pow, $ticket['pow']['bits']); $pow++);

        return ['_challenge' => $ticket['token'], '_pow' => (string) $pow];
    };
    $send = static fn (array $payload = [], array $request = []): array => $service->submit($form->id, $payload + ['name' => 'Eva', 'email' => 'eva@example.org', 'message' => 'Guten Tag ' . wp_rand()], [], $request + ['ip' => '192.0.2.' . wp_rand(1, 250), 'origin' => home_url()]);
    $secure(['proof_of_work' => 'low']);
    $check('form is published', 200, $api('POST', "/forms/{$form->id}/publish")->get_status());
    $check('no ticket', 419, $send()['status']);
    $check('unsolved ticket', 419, $send(['_pow' => 'x'] + $ticket())['status']);
    $check('solved ticket', 201, $send($used = $ticket())['status']);
    $check('used ticket', 409, $send($used)['status']);
    $check('foreign website', 403, $send($ticket(), ['origin' => 'https://example.org'])['status']);
    $check('no origin', 201, $send($ticket(), ['origin' => null])['status']);
    $check('trap field', null, $send(['_honeypot' => 'x'])['body']['submission_id']);
    $check('large answers', 413, $send($ticket(), ['payload_bytes' => 300000])['status']);
    $secure(['replay_protection' => false]);
    $check('ticket used twice, allowed', [201, 201], [$send($used = $ticket())['status'], $send($used)['status']]);
    $secure(['challenge' => false, 'require_origin' => true, 'min_submit_seconds' => 5]);
    $check('origin required', 403, $send([], ['origin' => null])['status']);
    $check('too fast', 422, $send(['_started_at' => time() - 1])['status']);
    $check('visitor with a fast clock', 201, $send(['_started_at' => time() + 600])['status']);
    $secure(['challenge' => false, 'silent_reject' => false]);
    $check('trap field, told', 422, $send(['_honeypot' => 'x'])['status']);
    $secure(['challenge' => false, 'content_heuristics' => ['enabled' => true, 'max_urls' => 1]]);
    $check('one link is fine', 'string', gettype($send(['message' => 'https://a.example and more text'])['body']['submission_id']));
    $check('spam gets no number', null, $send(['message' => 'https://a.example https://b.example [url=x]y[/url]'])['body']['submission_id']);
    $check('spam is kept as spam', '1', $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ncanvas_form_submissions WHERE form_id = %s AND status = 'spam'", $form->id)));
    $secure(['challenge' => false, 'rate_limit' => ['max' => 2]]);
    $check('limit per visitor', [201, 201, 429], array_map(static fn (): int => $send([], ['ip' => '198.51.100.7'])['status'], range(1, 3)));
    $secure(['challenge' => false, 'rate_limit' => ['max' => 500, 'global_max' => 2]]);
    $check('limit for the form', [201, 201, 429], array_map(static fn (): int => $send()['status'], range(1, 3)));

    // Rights
    $check('administrators see the versions of the server', PHP_VERSION, $config()['system']['php'] ?? null);
    foreach (['editor' => [200, 403, 403], 'author' => [403, 403, 403], 'subscriber' => [403, 403, 403]] as $role => $expected) {
        $users[] = $user = wp_insert_user(['user_login' => 'ncanvas_check_' . $role, 'user_pass' => wp_generate_password(), 'role' => $role]);
        wp_set_current_user($user);
        $check("rights of {$role}", $expected, [
            $api('GET', '/websites/site/pages')->get_status(),
            $api('POST', '/themes', ['name' => 'x'])->get_status(),
            $api('POST', '/website-creations', ['brief' => ['name' => 'x']])->get_status(),
        ]);
        $check("{$role} does not see the versions of the server", [NCANVAS_VERSION, false], [$config()['version'], isset($config()['system'])]);
        $check("{$role} designs", false, Permissions::allows('web.pages.design'));
    }
    wp_set_current_user(0);
    $check('visitors', 401, $api('GET', '/websites/site/pages')->get_status());

    // Shortcodes: visitors get the result, previews the name unless asked, the readable copy keeps them, foreign text never runs one
    wp_set_current_user($admin);
    add_shortcode('nc_check', static fn ($attributes, $content): string => '<div class="nc-ran">' . ($attributes['n'] ?? '') . $content . '</div>');
    $post = $page(['post_title' => 'Foreign [nc_check n="9"]', 'post_name' => 'ncanvas-shortcodes']);
    $id = PageSync::adopt($post);
    $element = static fn (string $node, string $tag, string $text, array $bindings = []): array => ['id' => $node, 'type' => 'element', 'props' => ['tag' => $tag, 'text' => $text], 'bindings' => $bindings];
    $components[] = $component = json_decode((string) wp_json_encode($api('POST', '/components', ['name' => 'nc check'])->get_data()), true)['data']['component']['id'];
    $master = PageDocument::empty('nc_check_master')->toArray();
    $master['root']['children'] = [['children' => [
        $element('nc_check_p', 'p', '1 < 2 [nc_check n="7"]<script>x</script>in[/nc_check] & more'),
        $element('nc_check_h', 'h2', '', ['text' => ['source' => 'page.title']]),
    ]] + $element('nc_check_box', 'div', '')];
    $check('component', 200, $api('PUT', "/components/{$component}/definition", ['document' => $master, 'variants' => [['id' => 'default', 'name' => 'Default', 'node_overrides' => []]], 'expected_revision' => 1])->get_status());
    $document = PageDocument::empty('nc_check_root')->toArray();
    $document['root']['children'] = [['id' => 'nc_check_use', 'type' => 'component_instance', 'props' => ['component_id' => $component, 'variant_id' => 'default', 'public_props' => [], 'slots' => [], 'local_overrides' => []]]];
    \NCanvas\make(WebPageDocumentRepositoryContract::class)->upsertForPage($id, 'site', 'wp', PageDocument::fromArray($document)->toArray(), 2);
    $preview = static function (array $query) use ($id): string {
        $request = new WP_REST_Request('GET', "/ncanvas/v1/websites/site/render/pages/{$id}/html");
        $request->set_query_params($query);
        $html = (string) (json_decode((string) wp_json_encode(rest_do_request($request)->get_data()), true)['data']['html'] ?? '');

        return preg_match('~<main data-page-main>(.*)</main>~s', $html, $m) === 1 ? $m[1] : $html;
    };
    $named = $preview([]);
    $check('preview names shortcodes', [false, true], [str_contains($named, 'nc-ran'), str_contains($named, 'data-ncanvas-shortcode')]);
    // Older versions of WordPress remove the script tag, but keep its content as text.
    $ran = str_replace('7xin', '7in', $preview(['shortcodes' => '1']));
    $check('preview runs shortcodes when asked', [true, 1, false, true], [str_contains($ran, '1 &lt; 2 <div class="nc-ran">7in</div> &amp; more'), substr_count($ran, 'nc-ran'), str_contains($ran, '<script>x'), str_contains($ran, 'Foreign &#91;nc_check')]);
    $check('publish', 200, $api('POST', "/websites/site/pages/{$id}/publish")->get_status());
    // Older versions of WordPress write the entity with three digits.
    $copy = str_replace('&#091;', '&#91;', get_post($post->ID)->post_content);
    $check('readable copy keeps shortcodes', [true, true, false], [str_contains($copy, '[nc_check n="7"]'), str_contains($copy, 'Foreign &#91;nc_check'), str_contains($copy, 'nc-ran')]);
    $check('visitors get the result', true, str_contains(\NCanvas\make(\NCanvas\Engine\Services\WebDocumentService::class)->renderPublishedPageHtml($id), '<div class="nc-ran">7'));
    $direction = static fn (string $lang): int => preg_match('~^<!DOCTYPE html><html[^>]* dir="rtl"~', \NCanvas\make(\NCanvas\Engine\Services\WebDocumentRenderer::class)->renderDocument(PageDocument::empty('nc_check_root'), [], ['lang' => $lang]));
    $check('direction follows the language', [1, 1, 0, 0], array_map($direction, ['ar', 'fa-IR', 'de', 'arn']));
    remove_shortcode('nc_check');

    // The frames' font route reads font files and nothing else
    $font = static function (string $file): int {
        $request = new WP_REST_Request('GET', '/ncanvas/v1/public/font');
        $request->set_param('file', $file);

        return rest_do_request($request)->get_status();
    };
    $fonts = wp_get_upload_dir()['basedir'] . '/ncanvas/fonts';
    wp_mkdir_p($fonts . '/ncanvas-check');
    file_put_contents($fonts . '/ncanvas-check/400.woff2', 'x');
    file_put_contents($fonts . '/ncanvas-check/400.php', 'x');
    $check('font route', [200, 404, 404, 404], array_map($font, ['ncanvas-check/400.woff2', 'ncanvas-check/400.php', '../fonts/ncanvas-check/400.woff2', 'ncanvas-check/500.woff2']));
} finally {
    wp_set_current_user($admin);
    require_once ABSPATH . 'wp-admin/includes/user.php';
    array_map('unlink', glob(wp_get_upload_dir()['basedir'] . '/ncanvas/fonts/ncanvas-check/*') ?: []);
    @rmdir(wp_get_upload_dir()['basedir'] . '/ncanvas/fonts/ncanvas-check');
    foreach ($posts as $id) {
        is_int($id) && wp_delete_post($id, true);
    }
    foreach ($users as $id) {
        is_int($id) && wp_delete_user($id);
    }
    foreach ($components as $id) {
        $wpdb->delete($wpdb->prefix . 'ncanvas_components', ['id' => $id]);
    }
    foreach ($formIds as $id) {
        $wpdb->delete($wpdb->prefix . 'ncanvas_form_submissions', ['form_id' => $id]);
        $wpdb->delete($wpdb->prefix . 'ncanvas_forms', ['id' => $id]);
    }
}

echo $failed === 0 ? "All checks passed.\n" : "{$failed} failed.\n";
exit($failed === 0 ? 0 : 1);

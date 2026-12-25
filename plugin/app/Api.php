<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Engine\Repositories\WebFormRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Services\WebFormSubmissionService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;

/** The engine's HTTP API under `ncanvas/v1`, signed in through WordPress's REST cookie and nonce. */
final class Api
{
    private const NAMESPACE = 'ncanvas/v1';

    public static function register(): void
    {
        $methods = 'GET, POST, PUT, PATCH, DELETE';
        register_rest_route(self::NAMESPACE, '/(?P<path>(?:public|collect)/.+)', [
            'methods' => 'GET, POST',
            'callback' => [self::class, 'dispatch'],
            // Forms and analytics are for visitors; tokens, origins and rate limits guard them in the engine.
            'permission_callback' => '__return_true',
            'show_in_index' => false,
        ]);
        register_rest_route(self::NAMESPACE, '/(?P<path>(?!public/|collect/).+)', [
            'methods' => $methods,
            'callback' => [self::class, 'dispatch'],
            // The least the builder needs; every action checks its own permission on top.
            'permission_callback' => static fn (): bool => current_user_can('edit_pages'),
            'show_in_index' => false,
        ]);
        add_filter('rest_pre_serve_request', [self::class, 'serve'], 10, 2);
    }

    public static function dispatch(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $path = '/' . untrailingslashit((string) $request->get_url_params()['path']);
        $method = $request->get_method();
        if ($method === 'POST' && preg_match('~^/public/forms/([\w-]+)/ticket$~', $path, $m) === 1) {
            return self::ticket($m[1]);
        }
        if ($method === 'GET' && $path === '/public/font') {
            return self::font((string) $request->get_param('file'));
        }
        if ($method === 'POST' && $path === '/wordpress-element') {
            // The canvas shows no single post, so elements about "the post" stay a placeholder there.
            $kind = (string) $request->get_param('kind');

            return new \WP_REST_Response(['success' => true, 'data' => ['html' => in_array($kind, ['html', 'sidebar'], true) ? WordPressElement::preview((bool) $request->get_param('shortcodes'), null, static fn (): string => WordPressElement::render($kind, (string) $request->get_param('code'))) : '']]);
        }
        if ($method === 'POST' && in_array($path, ['/ai/page', '/ai/texts'], true)) {
            return self::assistant($request, $path);
        }
        foreach (require __DIR__ . '/routes.php' as [$verb, $pattern, $controller, $action]) {
            if ($verb !== $method || preg_match('~^' . preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $pattern) . '$~', $path, $m) !== 1) {
                continue;
            }
            $parameters = array_map(rawurldecode(...), array_filter($m, is_string(...), ARRAY_FILTER_USE_KEY));

            return self::run($request, $controller, $action, $parameters);
        }

        return new \WP_Error('ncanvas_no_route', __('This address does not exist.', 'ncanvas'), ['status' => 404]);
    }

    private static function assistant(\WP_REST_Request $request, string $path): \WP_REST_Response
    {
        [$permission, $ask] = $path === '/ai/page' ? ['web.pages.design', Assistant::page(...)] : ['web.pages.update', Assistant::texts(...)];
        if (!Permissions::allows($permission)) {
            return new \WP_REST_Response(['success' => false, 'error' => __('You are not allowed to do this.', 'ncanvas')], 403);
        }
        $answer = $ask($request);

        return is_wp_error($answer)
            ? new \WP_REST_Response(['success' => false, 'error' => $answer->get_error_message(), 'error_code' => strtoupper((string) $answer->get_error_code())], (int) ($answer->get_error_data()['status'] ?? 500))
            : new \WP_REST_Response(['success' => true, 'data' => $answer]);
    }

    /** @param array<string, string> $parameters */
    private static function run(\WP_REST_Request $request, string $controller, string $action, array $parameters): \WP_REST_Response
    {
        if ($controller === 'WebAssetController') {
            // Every file of the media library belongs to the whole site.
            unset($parameters['websiteId']);
        }
        if ($action === 'create' && $controller === 'WebBlueprintController' && !$request->get_param('replace') && self::hasPublishedPages()) {
            return self::response(Response::json([
                'success' => false,
                'error' => __('This site already has published NCanvas pages. A new design replaces its theme and its menus; the published pages stay and new pages are added as drafts.', 'ncanvas'),
                'error_code' => 'NCANVAS_SITE_EXISTS',
            ], 409));
        }
        $pageId = $parameters['pageId'] ?? ($controller === 'WebPageController' ? $parameters['id'] ?? null : null);
        $postId = $pageId !== null ? Pages::postId($pageId) : null;
        Front::speak($postId);

        if ($controller === 'WebPublicFormController') {
            // The form sends the language of its page, so an answer the server refuses is explained in it.
            $language = str_starts_with(strtolower((string) $request->get_header('accept_language')), 'de') ? 'de_DE' : 'en_US';
            add_filter('determine_locale', static fn (): string => $language);
        }
        if ($controller === 'WebFormController' && $action === 'store') {
            // The fields and buttons of a new form speak to visitors, not to the person who creates it.
            $language = make(WebsiteRepositoryContract::class)->findById(WEBSITE)?->defaultLanguage;
            add_filter('determine_locale', static fn (string $locale): string => $language ?? $locale);
        }

        return self::response(WordPressElement::preview((bool) $request->get_param('shortcodes'), $postId, static fn (): Response => make('NCanvas\\Engine\\Controllers\\' . $controller)->$action(new Request($request, $parameters), ...$parameters)));
    }

    private static function hasPublishedPages(): bool
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ncanvas_pages WHERE status = 'published' AND deleted_at IS NULL") > 0;
    }

    private static function ticket(string $formId): \WP_REST_Response
    {
        $form = make(WebFormRepositoryContract::class)->findById($formId);
        if ($form === null || !$form->isPublished()) {
            return new \WP_REST_Response(['success' => false], 404);
        }
        $response = new \WP_REST_Response(['success' => true, 'data' => make(WebFormSubmissionService::class)->ticket($form)]);
        $response->header('Cache-Control', 'no-store');

        return $response;
    }

    /** A font for the previews: their frames have no origin, and servers rarely share font files with those. */
    private static function font(string $file): \WP_REST_Response
    {
        $path = wp_get_upload_dir()['basedir'] . '/ncanvas/fonts/' . $file;
        if (preg_match('~^[\w-]+(?:/[\w-]+){1,2}\.(woff2?|otf|ttf)$~D', $file, $m) !== 1 || !is_file($path)) {
            return new \WP_REST_Response(['success' => false], 404);
        }
        $response = new RawResponse();
        $response->raw = (string) file_get_contents($path);
        $response->header('Content-Type', 'font/' . $m[1]);
        $response->header('Access-Control-Allow-Origin', '*');
        $response->header('Cache-Control', 'public, max-age=31536000, immutable');

        return $response;
    }

    private static function response(Response $answer): \WP_REST_Response
    {
        $response = new RawResponse(null, $answer->getStatusCode());
        foreach (array_keys($answer->getHeaders()) as $name) {
            $response->header($name, $answer->getHeaderLine($name));
        }
        if (str_contains($answer->getHeaderLine('Content-Type'), 'application/json')) {
            // Objects stay objects, so an empty one is not turned into a list on the way out.
            $response->set_data(json_decode($answer->getBodyAsString()));
        } else {
            $response->raw = $answer->getBodyAsString();
        }

        return $response;
    }

    /** Pages, exports, scripts and files are sent as they are, not as JSON. */
    public static function serve(bool $served, mixed $result): bool
    {
        if ($served || !$result instanceof RawResponse || $result->raw === null) {
            return $served;
        }
        if ($result->get_status() !== 204) {
            echo $result->raw; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }

        return true;
    }
}

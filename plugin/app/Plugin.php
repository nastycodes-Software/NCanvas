<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Engine\Analytics\AnalyticsRetentionService;
use NCanvas\Engine\Analytics\AnalyticsSettingsService;
use NCanvas\Engine\Blueprints\Creation\WebsiteCreationService;
use NCanvas\Engine\Components\BuiltInComponentLibrary;
use NCanvas\Engine\Controllers\WebBlueprintController;
use NCanvas\Engine\Document\ComponentRegistry;
use NCanvas\Engine\Document\DocumentOperations;
use NCanvas\Engine\Forms\FormRenderer;
use NCanvas\Engine\Forms\ManagedFormResolver;
use NCanvas\Engine\Rendering\WebDynamicPages;
use NCanvas\Engine\Repositories as Repo;
use NCanvas\Engine\Services as Service;
use NCanvas\Engine\Support as Support;
use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Cache\CacheContract;
use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class Plugin
{
    private static ?Container $container = null;

    public static function boot(): void
    {
        add_action('init', [self::class, 'translate'], 0);
        add_action('change_locale', [self::class, 'translate']);
        Installer::install();
        if (get_option('ncanvas_install_error')) {
            add_action('admin_notices', static function (): void {
                wp_admin_notice(esc_html(sprintf(
                    /* translators: %s: database error message */
                    __('NCanvas could not create its tables. It needs MySQL 8.0.13 or MariaDB 10.2 or later. Database message: %s', 'ncanvas'),
                    (string) get_option('ncanvas_install_error'),
                )), ['type' => 'error']);
            });

            return;
        }
        PageSync::register();
        Front::register();
        Admin::register();
        Updater::register();
        add_action('rest_api_init', [Api::class, 'register']);
        add_action('init', static function (): void {
            if (!wp_next_scheduled('ncanvas_daily')) {
                wp_schedule_event(time(), 'daily', 'ncanvas_daily');
            }
        });
        add_action('ncanvas_daily', static function (): void {
            make(AnalyticsRetentionService::class)->prune();
        });
    }

    /** One German file for de_DE, de_AT, de_CH and their formal variants. */
    public static function translate(): void
    {
        unload_textdomain('ncanvas', true);
        if (str_starts_with(determine_locale(), 'de')) {
            load_textdomain('ncanvas', dirname(__DIR__) . '/languages/ncanvas-de_DE.mo');
        }
    }

    public static function container(): Container
    {
        return self::$container ??= new Container(self::factories());
    }

    /** @return array<string, \Closure(Container): object> */
    private static function factories(): array
    {
        $folder = static fn (): string => wp_get_upload_dir()['basedir'] . '/ncanvas/';
        $faces = static fn (Container $c): \Closure => static fn (string $family, array $weights, array $italic = []): array => $c->make(Support\WebFontPreviewCache::class)->ensure($family, $weights, $italic);
        $renderer = static fn (Container $c): Service\WebDocumentRenderer => new Service\WebDocumentRenderer(
            $c->make(Service\WebThemeCompiler::class),
            $c->make(FormRenderer::class),
            $c->make(Support\WebAssetStorage::class),
            $c->make(Support\WebAssetUrlResolver::class),
        );
        $factories = [
            Connection::class => static fn (): Connection => new Connection($GLOBALS['wpdb']),
            CacheContract::class => static fn (): Cache => new Cache(),
            EventBusContract::class => static fn (): EventBus => new EventBus(),
            // WordPress owns these four; the engine reads and writes them through adapters.
            Repo\WebsiteRepositoryContract::class => static fn (Container $c): Site => new Site($c->make(Repo\DatabaseWebsiteRepository::class)),
            Repo\WebPageRepositoryContract::class => static fn (Container $c): Pages => new Pages($c->make(Repo\DatabaseWebPageRepository::class)),
            Repo\WebAssetRepositoryContract::class => static fn (): Media => new Media(),
            Repo\WebAssetFolderRepositoryContract::class => static fn (): MediaFolders => new MediaFolders(),
            Repo\WebMenuRepositoryContract::class => static fn (): Menus => new Menus(),
            Repo\WebMenuItemRepositoryContract::class => static fn (): MenuItems => new MenuItems(),
            Repo\WebComponentRepositoryContract::class => static fn (Container $c): object => new Repo\BuiltInAwareComponentRepository($c->make(Repo\DatabaseWebComponentRepository::class), BuiltInComponentLibrary::instance()),
            Support\WebFontHttpClientContract::class => static fn (): object => new Support\WordPressWebFontHttpClient(),
            Support\WebFontStorage::class => static fn (): object => new Support\WebFontStorage($folder()),
            Support\WebFontPreviewCache::class => static fn (Container $c): object => new Support\WebFontPreviewCache($folder(), $c->make(Support\WebFontHttpClientContract::class)),
            Support\WebFormUploadStorage::class => static fn (): object => new Support\WebFormUploadStorage(PrivateFolder::path()),
            Support\WebAssetUrlResolver::class => static fn (Container $c): object => new Support\WebAssetUrlResolver(
                self::origin(),
                static fn (string $id): ?string => $c->make(Repo\WebAssetRepositoryContract::class)->findById($id)?->path,
            ),
            Service\WebDocumentRenderer::class => static function (Container $c) use ($renderer): object {
                $shared = $renderer($c);
                $shared->setFormProvider(static fn (string $id, bool $preview, ?string $workspace = null): ?object => ManagedFormResolver::resolve($c->make(Repo\WebFormRepositoryContract::class), $id, $preview, $workspace));
                $shared->setMenuProvider(static fn (string $website, string $identifier, ?string $locale = null): ?array => $c->make(Service\WebNavigationService::class)->renderableMenu($website, $identifier, $locale));

                return $shared;
            },
            WebDynamicPages::class => static function (): object {
                $pages = new WebDynamicPages();
                $pages->register(new Templates());

                return $pages;
            },
            WebsiteCreationService::class => static fn (Container $c): object => new WebsiteCreationService(
                $c->make(Repo\DatabaseWebWebsiteCreationRepository::class),
                $c->make(\NCanvas\Engine\Blueprints\Creation\PlanInstantiator::class),
                $c->make(\NCanvas\Engine\Blueprints\Creation\FontInstaller::class),
                $c->make(Support\IdGenerator::class),
                $c->make(Repo\WebFontRepositoryContract::class),
                $faces($c),
                // A plan's menus and forms are not the site's, so a preview gets a renderer without them.
                static fn (): object => $renderer($c),
                $c->make(Service\WebPublishingService::class),
                assets: $c->make(Service\WebAssetService::class),
                publicRoot: $folder(),
            ),
            WebBlueprintController::class => static fn (Container $c): object => new WebBlueprintController($c->make(AuthService::class), $c->make(WorkspaceContextService::class), $c->make(WebsiteCreationService::class), $faces($c)),
            Service\WebDocumentService::class => static function (Container $c): object {
                $service = new Service\WebDocumentService(
                    $c->make(Repo\WebPageDocumentRepositoryContract::class),
                    $c->make(Repo\WebPageDocumentRevisionRepositoryContract::class),
                    $c->make(Repo\WebPageRepositoryContract::class),
                    $c->make(Repo\WebWebsiteThemeRepositoryContract::class),
                    $c->make(Repo\WebThemeRepositoryContract::class),
                    $c->make(DocumentOperations::class),
                    $c->make(ComponentRegistry::class),
                    $c->make(Service\WebDocumentRenderer::class),
                    $c->make(Support\IdGenerator::class),
                    $c->make(Service\WebComponentResolver::class),
                    $c->make(Service\WebThemeFontResolver::class),
                    $c->make(Repo\WebsiteRepositoryContract::class),
                    $c->make(Repo\WebDataSetRepositoryContract::class),
                    $c->make(Repo\WebTemplateRepositoryContract::class),
                    $c->make(Repo\WebFormRepositoryContract::class),
                );
                $service->addScopeProvider(new Scopes());
                $service->addRuntimeOptionsProvider(new \NCanvas\Engine\Runtime\WebRuntimeOptions($c->make(AnalyticsSettingsService::class)));
                $service->setDynamicPages($c->make(WebDynamicPages::class));

                return $service;
            },
        ];
        // `XyzRepositoryContract` without an adapter above is the engine's own `DatabaseXyzRepository`.
        foreach (glob(dirname(__DIR__) . '/engine/Repositories/*Contract.php') ?: [] as $file) {
            $contract = 'NCanvas\\Engine\\Repositories\\' . basename($file, '.php');
            $factories[$contract] ??= static fn (Container $c): object => $c->make('NCanvas\\Engine\\Repositories\\Database' . basename($file, 'Contract.php'));
        }

        return $factories;
    }

    /** Scheme and host of the site; every path the engine stores is relative to it. */
    public static function origin(): string
    {
        $home = wp_parse_url(home_url());

        return $home['scheme'] . '://' . $home['host'] . (isset($home['port']) ? ':' . $home['port'] : '');
    }
}

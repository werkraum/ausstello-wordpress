<?php

declare(strict_types=1);

namespace Werkraum\Ausstello;

use Werkraum\Ausstello\Admin\AdminActions;
use Werkraum\Ausstello\Admin\Menu;
use Werkraum\Ausstello\Admin\SettingsPage;
use Werkraum\Ausstello\Admin\ShortcodePage;
use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Client\Log;
use Werkraum\Ausstello\Client\TransientCache;
use Werkraum\Ausstello\Client\WpHttpFetcher;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Head\CoreHead;
use Werkraum\Ausstello\Head\HeadState;
use Werkraum\Ausstello\Head\RankMathHead;
use Werkraum\Ausstello\Head\YoastHead;
use Werkraum\Ausstello\Output\Assets;
use Werkraum\Ausstello\Output\Blocks;
use Werkraum\Ausstello\Output\CspNonce;
use Werkraum\Ausstello\Output\EditorAssets;
use Werkraum\Ausstello\Output\Renderer;
use Werkraum\Ausstello\Output\Shortcodes;
use Werkraum\Ausstello\Pages\PageScanner;
use Werkraum\Ausstello\Pages\RegistryHooks;
use Werkraum\Ausstello\Request\ListQueryBuilder;
use Werkraum\Ausstello\Request\PageState;
use Werkraum\Ausstello\Request\Prefetch;
use Werkraum\Ausstello\Request\PrefetchHooks;
use Werkraum\Ausstello\Request\RequestContext;
use Werkraum\Ausstello\Rest\OptionsController;
use Werkraum\Ausstello\Routing\PageParam;
use Werkraum\Ausstello\Routing\RealPageWins;
use Werkraum\Ausstello\Routing\DetailRoutes;
use Werkraum\Ausstello\Routing\Rewrite;
use Werkraum\Ausstello\Routing\SlashPolicy;
use Werkraum\Ausstello\Routing\PrefixSync;
use Werkraum\Ausstello\Sitemap\SitemapSource;
use Werkraum\Ausstello\Sitemap\Sitemaps;
use Werkraum\Ausstello\Update\Updater;

/**
 * Einstiegspunkt des Plugins. Registriert die einzelnen Teile (Routing, Kopf,
 * Ausgabe, Admin, Sitemap) genau einmal je Anfrage.
 */
final class Plugin
{
    private static ?self $instance = null;

    private function __construct()
    {
    }

    public static function boot(): void
    {
        if (self::$instance === null) {
            self::$instance = new self();
            self::$instance->register();
        }
    }

    public static function instance(): ?self
    {
        return self::$instance;
    }

    /**
     * Nur fuer Tests: naechstes boot() baut neu auf.
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    private function register(): void
    {
        (new RegistryHooks())->register();
        (new Rewrite())->register();
        (new RealPageWins())->register();
        (new PageParam())->register();
        (new SlashPolicy())->register();

        $settings = Settings::fromWordPress();
        $log = new Log();
        $client = new EnvelopeClient(new WpHttpFetcher(AUSSTELLO_VERSION), new TransientCache(), $log, $settings);
        $state = new PageState();
        $assets = new Assets();
        $builder = new ListQueryBuilder();

        (new PrefetchHooks(new Prefetch($client, PageScanner::forWordPress(), $builder, $state, $log), $state, $assets))->register();
        (new CoreHead($state))->register();
        (new YoastHead($state))->register();
        (new RankMathHead($state))->register();
        $renderer = new Renderer(
            $client,
            $builder,
            $state,
            $log,
            // Vorschau im Editor (REST): neutrale Anfrage statt der REST-Adresse
            static fn (): RequestContext => self::isRest()
                ? new RequestContext('/')
                : RequestContext::fromGlobals((string) get_query_var(DetailRoutes::QUERY_VAR)),
            static function (HeadState $head) use ($assets): void {
                $assets->enqueue($head);
            },
            static fn (): bool => self::isRest(),
        );
        (new Shortcodes($renderer))->register();
        (new CspNonce())->register();
        (new Blocks($renderer))->register();
        (new EditorAssets($client, $assets, $settings))->register();
        $options = new OptionsController($client);
        $options->register();
        $sitemap = new SitemapSource($client);
        (new Sitemaps($sitemap))->register();
        $prefixSync = new PrefixSync($sitemap);
        $prefixSync->register();
        (new Updater(AUSSTELLO_FILE))->register();

        if (is_admin()) {
            $cache = new TransientCache();
            (new AdminActions(static function () use ($cache): void {
                $cache->flush();
            }))->register();
            $settingsPage = new SettingsPage($client, $sitemap, $prefixSync);
            $settingsPage->register();
            (new Menu($settingsPage, new ShortcodePage($options)))->register();
        }
    }

    private static function isRest(): bool
    {
        return defined('REST_REQUEST') && REST_REQUEST;
    }
}

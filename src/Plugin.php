<?php

declare(strict_types=1);

namespace Werkraum\Ausstello;

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Client\Log;
use Werkraum\Ausstello\Client\TransientCache;
use Werkraum\Ausstello\Client\WpHttpFetcher;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Head\CoreHead;
use Werkraum\Ausstello\Head\HeadState;
use Werkraum\Ausstello\Output\Assets;
use Werkraum\Ausstello\Output\Renderer;
use Werkraum\Ausstello\Output\Shortcodes;
use Werkraum\Ausstello\Pages\PageScanner;
use Werkraum\Ausstello\Pages\RegistryHooks;
use Werkraum\Ausstello\Request\ListQueryBuilder;
use Werkraum\Ausstello\Request\PageState;
use Werkraum\Ausstello\Request\Prefetch;
use Werkraum\Ausstello\Request\PrefetchHooks;
use Werkraum\Ausstello\Request\RequestContext;
use Werkraum\Ausstello\Routing\PageParam;
use Werkraum\Ausstello\Routing\RealPageWins;
use Werkraum\Ausstello\Routing\DetailRoutes;
use Werkraum\Ausstello\Routing\Rewrite;
use Werkraum\Ausstello\Routing\SlashPolicy;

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

        (new PrefetchHooks(new Prefetch($client, PageScanner::forWordPress(), $builder, $settings, $state, $log), $state, $assets))->register();
        (new CoreHead($state))->register();
        $renderer = new Renderer(
            $client,
            $builder,
            $state,
            $log,
            static fn (): RequestContext => RequestContext::fromGlobals((string) get_query_var(DetailRoutes::QUERY_VAR)),
            static function (HeadState $head) use ($assets): void {
                $assets->enqueue($head);
            },
            static fn (): bool => defined('REST_REQUEST') && REST_REQUEST,
        );
        (new Shortcodes($renderer))->register();
    }
}

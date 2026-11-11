<?php

declare(strict_types=1);

namespace Werkraum\Ausstello;

use Werkraum\Ausstello\Pages\RegistryHooks;
use Werkraum\Ausstello\Routing\PageParam;
use Werkraum\Ausstello\Routing\RealPageWins;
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
    }
}

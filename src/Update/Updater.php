<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Update;

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

/**
 * Updates im WordPress-Admin aus den GitHub-Releases des oeffentlichen Spiegels
 * (Spec Abschnitt 10) ueber Plugin Update Checker. Nur Releases mit angehaengtem
 * ausstello.zip zaehlen: der Quellcode-Zip von GitHub hat weder vendor/ noch build/
 * und wuerde das Plugin beim Update kaputt machen.
 *
 * Ohne Spiegel (oder ohne Netz) bricht nichts: Plugin Update Checker merkt sich den
 * Fehler still und fragt spaeter wieder.
 */
final readonly class Updater
{
    public const REPOSITORY = 'https://github.com/werkraum/ausstello-wordpress/';
    public const SLUG = 'ausstello';
    public const ASSET = '/^ausstello\.zip$/';

    /** Api::REQUIRE_RELEASE_ASSETS in Plugin Update Checker 5 */
    private const REQUIRE_RELEASE_ASSETS = 2;

    private \Closure $factory;

    /**
     * @param (\Closure(string, string, string): object)|null $factory baut den Update-Checker (Tests)
     */
    public function __construct(private string $pluginFile, ?\Closure $factory = null)
    {
        $this->factory = $factory ?? static fn (string $repository, string $file, string $slug): object => PucFactory::buildUpdateChecker($repository, $file, $slug);
    }

    public function register(): ?object
    {
        try {
            $checker = ($this->factory)(self::REPOSITORY, $this->pluginFile, self::SLUG);
            if (method_exists($checker, 'getVcsApi')) {
                $api = $checker->getVcsApi();
                if (is_object($api) && method_exists($api, 'enableReleaseAssets')) {
                    $api->enableReleaseAssets(self::ASSET, self::REQUIRE_RELEASE_ASSETS);
                }
            }

            return $checker;
        } catch (\Throwable $e) {
            error_log('ausstello: Update-Pruefung nicht verfuegbar: ' . $e->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions

            return null;
        }
    }
}

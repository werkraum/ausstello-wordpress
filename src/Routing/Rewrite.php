<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Routing;

use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Pages\PageRegistry;
use Werkraum\Ausstello\Pages\RegistryHooks;

/**
 * Registriert die Detail-Regeln und erzeugt die Rewrite-Regeln neu, sobald sich
 * die eigenen Regeln geaendert haben (Signatur in einer Option) - egal ob durch
 * gespeicherte Seiten, die Praefix-Einstellung, ein neu aus ausstello ermitteltes
 * Praefix (PrefixSync) oder die Aktivierung.
 * flush_rewrite_rules laeuft also nur bei einer Aenderung.
 */
final class Rewrite
{
    public const SIGNATURE_OPTION = 'ausstello_rewrite_signature';

    public function register(): void
    {
        add_filter('query_vars', [$this, 'queryVars']);
        add_action('init', [$this, 'addRules']);
        // spaet, damit die Regeln anderer Plugins auch schon stehen
        add_action('init', [$this, 'flushIfChanged'], 999);
    }

    /**
     * @param list<string> $vars
     * @return list<string>
     */
    public function queryVars(array $vars): array
    {
        $vars[] = DetailRoutes::QUERY_VAR;

        return $vars;
    }

    public function addRules(): void
    {
        foreach (self::rules() as $regex => $query) {
            add_rewrite_rule($regex, $query, 'top');
        }
    }

    public function flushIfChanged(): void
    {
        $signature = DetailRoutes::signature(self::rules());
        if (get_option(self::SIGNATURE_OPTION) !== $signature) {
            flush_rewrite_rules(false);
            update_option(self::SIGNATURE_OPTION, $signature, true);
        }
    }

    /**
     * Bei der Aktivierung laeuft init nicht mehr: Registry aufbauen, Signatur
     * verwerfen - die naechste Anfrage erzeugt die Regeln neu.
     */
    public static function activate(): void
    {
        RegistryHooks::rebuildNow();
        delete_option(self::SIGNATURE_OPTION);
    }

    /**
     * Regeln ohne das Plugin neu erzeugen lassen (WordPress baut sie beim naechsten Aufruf).
     */
    public static function deactivate(): void
    {
        delete_option('rewrite_rules');
        delete_option(self::SIGNATURE_OPTION);
    }

    /**
     * @return array<string, string>
     */
    private static function rules(): array
    {
        $detailPages = PageRegistry::fromOption()->detailPages();
        $settings = Settings::fromWordPress();
        $input = $settings->prefixMapping();

        return DetailRoutes::rules($detailPages, DetailPrefix::resolve($input['prefix'], $input['pageId'], $settings->detectedPrefix(), $detailPages)['mapping']);
    }
}

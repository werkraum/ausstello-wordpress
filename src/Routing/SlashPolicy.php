<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Routing;

use Werkraum\Ausstello\Pages\PageRegistry;

/**
 * ausstello-Seiten und Detailadressen leben ohne Schraegstrich am Ende (Spec
 * Abschnitt 4, Entscheidung 6): mit Schraegstrich -> 301 auf die Adresse ohne
 * (Query bleibt), ohne -> 200 (redirect_canonical dort aus). WordPress' eigene
 * Links auf diese Seiten kommen ohne Schraegstrich. Uebrige Seiten bleiben, wie
 * sie sind.
 *
 * Die Weiterleitung laeuft auf wp (19), vor dem Abruf beim Backend (PrefetchHooks, 20).
 */
final class SlashPolicy
{
    public function register(): void
    {
        add_action('wp', [$this, 'redirect'], 19);
        add_filter('redirect_canonical', [$this, 'disableCanonicalRedirect']);
        add_filter('page_link', [$this, 'pageLink'], 10, 2);
    }

    public function redirect(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (($method !== 'GET' && $method !== 'HEAD') || !self::appliesHere()) {
            return;
        }
        $target = self::redirectTarget(self::homeRelativeUri((string) ($_SERVER['REQUEST_URI'] ?? '')));
        if ($target !== null && wp_safe_redirect(home_url($target), 301, 'ausstello')) {
            exit;
        }
    }

    public function disableCanonicalRedirect(mixed $redirectUrl): mixed
    {
        return self::appliesHere() ? false : $redirectUrl;
    }

    public function pageLink(string $link, int $postId): string
    {
        $page = PageRegistry::fromOption()->page($postId);

        return $page !== null && $page['path'] !== '/' ? self::untrailing($link) : $link;
    }

    /**
     * Ziel der 301 fuer einen (zur Startseite relativen) Request-URI, sonst null.
     * Nur schlichte lokale Pfade: nichts, was als fremder Host gelesen werden kann
     * (//host, \host, kodiert), keine Steuerzeichen. Das Ziel endet nie auf "/",
     * eine zweite Weiterleitung gibt es also nicht.
     */
    public static function redirectTarget(string $requestUri): ?string
    {
        $queryPos = strpos($requestUri, '?');
        $path = $queryPos === false ? $requestUri : substr($requestUri, 0, $queryPos);
        $query = $queryPos === false ? '' : substr($requestUri, $queryPos + 1);

        if (!str_starts_with($path, '/') || $path === '/' || !str_ends_with($path, '/')) {
            return null;
        }
        $decoded = rawurldecode($path);
        foreach ([$path, $decoded] as $variant) {
            if (str_starts_with($variant, '//') || str_contains($variant, '\\') || preg_match('/[\x00-\x1f\x7f]/', $variant) === 1) {
                return null;
            }
        }
        $trimmed = rtrim($path, '/');
        if ($trimmed === '') {
            return null;
        }

        return $trimmed . ($query !== '' ? '?' . $query : '');
    }

    /**
     * Adresse ohne Schraegstrich vor Query/Fragment; die Startseite behaelt ihren.
     */
    public static function untrailing(string $url): string
    {
        $cut = strcspn($url, '?#');
        $base = substr($url, 0, $cut);
        $path = (string) parse_url($base, PHP_URL_PATH);
        if ($path === '' || $path === '/') {
            return $url;
        }

        return rtrim($base, '/') . substr($url, $cut);
    }

    /**
     * Gilt fuer Detailadressen und fuer Seiten in der Registry.
     */
    public static function appliesHere(): bool
    {
        if ((string) get_query_var(DetailRoutes::QUERY_VAR) !== '') {
            return true;
        }

        return is_page() && PageRegistry::fromOption()->page((int) get_queried_object_id()) !== null;
    }

    /**
     * REQUEST_URI ohne den Pfad der WordPress-Adresse (Installation in einem Unterordner).
     */
    private static function homeRelativeUri(string $requestUri): string
    {
        $homePath = rtrim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
        if ($homePath !== '' && str_starts_with($requestUri, $homePath . '/')) {
            return substr($requestUri, strlen($homePath));
        }

        return $requestUri;
    }
}

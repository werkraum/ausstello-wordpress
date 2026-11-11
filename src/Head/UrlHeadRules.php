<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

use Werkraum\Ausstello\Request\ListQueryBuilder;

/**
 * Kopf fuer eine Liste, deren Envelope vor der Ausgabe nicht bekannt ist
 * (Seitenbaukasten, Spec Abschnitt 5): Regeln allein aus der Adresse, wie
 * ListHeadBuilder im Backend. Besucherfilter -> noindex,follow, Canonical die
 * Seite; Seite 2 bis 10000 -> Canonical mit page=N, Titel "... – Seite N".
 * Ohne rel=prev/next und ohne noindex fuer Seiten jenseits der letzten - dafuer
 * braucht es das Ergebnis.
 */
final class UrlHeadRules
{
    /**
     * @param array<string, mixed> $get rohe Query-Parameter
     */
    public static function forList(array $get, string $pageCanonical, string $pageTitle): HeadState
    {
        if (self::hasVisitorFilter($get['filter'] ?? null)) {
            return new HeadState(robots: 'noindex,follow', canonical: $pageCanonical, rendered: true);
        }
        $page = CanonicalPage::number($get['page'] ?? null);
        if ($page === null) {
            return new HeadState(canonical: $pageCanonical, rendered: true);
        }

        return new HeadState(
            title: $pageTitle !== '' ? $pageTitle . ' – Seite ' . $page : null,
            canonical: CanonicalPage::withPage($pageCanonical, $get['page']),
            rendered: true,
        );
    }

    /**
     * Wie ListRequest::hasVisitorFilter() nach ListRequestFactory im Backend: nur, was
     * das Backend als Filter gelten laesst (Suchtext/Datum nicht leer, mindestens eine Id).
     */
    private static function hasVisitorFilter(mixed $filter): bool
    {
        if (!is_array($filter)) {
            return false;
        }
        foreach (ListQueryBuilder::FILTER_KEYS as $key) {
            $value = $filter[$key] ?? null;
            if ($key === 'query' || $key === 'startDate') {
                if (is_string($value) && trim($value) !== '') {
                    return true;
                }
                continue;
            }
            foreach (is_array($value) ? $value : [$value] as $id) {
                if ((is_int($id) && $id > 0) || (is_string($id) && $id !== '' && ctype_digit($id) && (int) $id > 0)) {
                    return true;
                }
            }
        }

        return false;
    }
}

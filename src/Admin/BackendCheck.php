<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

use Werkraum\Ausstello\Pages\PageRegistry;
use Werkraum\Ausstello\Routing\DetailPrefix;

/**
 * Abgleich (Spec Abschnitt 4): Fuehren die Termin-Adressen, die das Backend erzeugt
 * (Beispiel aus /sitemap), auf diese Website - Domain, Detail-Praefix, Detail-Seite?
 * Sonst gehen Canonical, Listenlinks und Sitemap ins Leere. Rein, ohne WordPress.
 */
final class BackendCheck
{
    private const WHERE = '„Veröffentlichung → Integration“';

    /**
     * @param string|null $exampleDetailUrl erster Eintrag der Backend-Sitemap (null: keine Termine oder nicht erreichbar)
     * @param array{prefix: string, pageId: int} $input Eingabe „Detail-Präfix → Detail-Seite“
     * @param string|null $detected zuletzt aus ausstello ermitteltes Praefix
     * @param array<int, string> $detailPages Seiten-Id => Pfad
     * @return list<array{message: string, field: bool}> field: gehoert zum Feld „Detail-Präfix“
     */
    public static function problems(?string $exampleDetailUrl, string $homeUrl, array $input, ?string $detected, array $detailPages): array
    {
        $backendPrefix = $detected;
        if ($exampleDetailUrl !== null) {
            $detection = DetailPrefix::detect($exampleDetailUrl, $homeUrl);
            if ($detection['prefix'] === null) {
                return [[
                    'message' => sprintf(
                        'Das Backend erzeugt Termin-Adressen auf %s (z. B. %s), diese Website ist %s. Bitte in ausstello unter %s die Adresse dieser Website eintragen.',
                        $detection['host'],
                        $exampleDetailUrl,
                        strtolower((string) parse_url($homeUrl, PHP_URL_HOST)),
                        self::WHERE,
                    ),
                    'field' => false,
                ]];
            }
            $backendPrefix = $detection['prefix'];
        }

        $resolved = DetailPrefix::resolve($input['prefix'], $input['pageId'], $detected, $detailPages);
        if ($resolved['prefix'] === null) {
            return [self::field(sprintf(
                'Das Detail-Präfix ließ sich nicht aus ausstello ermitteln (noch keine veröffentlichten Termine oder Backend nicht erreichbar). Bitte von Hand eintragen – es muss 1:1 mit dem Detail-Pfad in ausstello unter %s übereinstimmen.',
                self::WHERE,
            ))];
        }

        $problems = [];
        if ($resolved['prefix'] === '/') {
            $problems[] = self::field(sprintf(
                'Termin-Adressen direkt unter der Domain (/<termin>) gehen nicht. Bitte in ausstello unter %s einen Detail-Pfad wie /veranstaltungen/ eintragen.',
                self::WHERE,
            ));
        } elseif ($resolved['pageId'] === null) {
            $problems[] = self::field($detailPages === []
                ? sprintf('Es gibt noch keine Detail-Seite für die Termine unter %s. Bitte eine Seite mit dem Block „ausstello Detail-Seite“ (oder dem Shortcode [ausstello_detail]) anlegen.', $resolved['prefix'])
                : sprintf('Bitte die Detail-Seite wählen, die die Termine unter %s zeigt.', $resolved['prefix']));
        }

        if ($resolved['source'] === 'manual' && $backendPrefix !== null) {
            $served = array_map([PageRegistry::class, 'normalize'], array_values($detailPages));
            $served[] = PageRegistry::normalize($resolved['prefix']);
            if (!in_array(PageRegistry::normalize($backendPrefix), $served, true)) {
                $problems[] = self::field(sprintf(
                    'ausstello erzeugt Termin-Adressen unter %s%s, hier ist %s eingetragen. Das Detail-Präfix muss 1:1 mit dem Detail-Pfad in ausstello unter %s übereinstimmen. Feld leeren, um es automatisch zu übernehmen.',
                    $backendPrefix,
                    $exampleDetailUrl !== null ? ' (z. B. ' . $exampleDetailUrl . ')' : '',
                    $resolved['prefix'],
                    self::WHERE,
                ));
            }
        }

        return $problems;
    }

    /**
     * Zurueck-Link eines Termins: Ohne Listen-URL in ausstello fehlt er, wenn der Termin
     * direkt aufgerufen wird (aus der Liste heraus nimmt er den Browserverlauf). Eine
     * fremde Domain meldet schon problems().
     *
     * @param string|null $backUrl Ziel des Links, null wenn er fehlt
     * @param array<int, string> $listPages Seiten mit ausstello-Liste, Seiten-Id => Pfad
     * @return list<array{message: string, field: bool}>
     */
    public static function listProblems(?string $backUrl, string $homeUrl, array $listPages): array
    {
        if ($backUrl === null) {
            return [['message' => sprintf(
                'In ausstello ist keine Listen-URL eingetragen: Termine, die direkt aufgerufen werden (z. B. aus einer Suchmaschine), haben keinen „zurück“-Link. Bitte unter %s die Adresse der Seite mit der Terminliste eintragen.',
                self::WHERE,
            ), 'field' => false]];
        }
        $back = parse_url($backUrl);
        $home = parse_url($homeUrl);
        if (strtolower((string) ($back['host'] ?? '')) !== strtolower((string) ($home['host'] ?? ''))) {
            return [];
        }
        $path = PageRegistry::normalize((string) ($back['path'] ?? '/'));
        $homePath = PageRegistry::normalize((string) ($home['path'] ?? '/'));
        if ($homePath !== '/' && ($path === $homePath || str_starts_with($path, $homePath . '/'))) {
            $path = PageRegistry::normalize(substr($path, strlen($homePath)));
        }
        if (in_array($path, array_map([PageRegistry::class, 'normalize'], array_values($listPages)), true)) {
            return [];
        }

        return [['message' => sprintf(
            'Die Listen-URL in ausstello (%s) führt auf keine Seite mit ausstello-Liste. Der „zurück“-Link eines direkt aufgerufenen Termins geht dorthin. Bitte unter %s die Adresse der Seite mit der Terminliste eintragen.',
            $backUrl,
            self::WHERE,
        ), 'field' => false]];
    }

    /**
     * @return array{message: string, field: bool}
     */
    private static function field(string $message): array
    {
        return ['message' => $message, 'field' => true];
    }
}

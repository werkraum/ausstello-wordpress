<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Config;

/**
 * Die Plugin-Einstellungen, einmal gelesen und geprueft (Port von TYPO3
 * ExtensionSettings). Der Pfad einer eingetragenen Backend-Adresse wird bewusst
 * verworfen - die Endpunkte liegen immer unter /einbettung/v2/ des Hosts.
 * Zugangsdaten in der Adresse (https://user:pass@host) gelten nur fuer den Abruf
 * durch den Server und stehen nie in backendBaseUrl() (Cache-Schluessel, Logs,
 * Admin-Hinweise, Asset-Adressen).
 *
 * Die Backend-Werte lassen sich per Konstante in wp-config.php festlegen; dann
 * gelten sie vor der Option und das Feld im Admin ist gesperrt.
 */
final class Settings
{
    /** Einstellung => Konstante in wp-config.php */
    public const CONSTANTS = [
        'backend_url' => 'AUSSTELLO_BACKEND_URL',
        'timeout' => 'AUSSTELLO_TIMEOUT',
        'cache_max_lifetime' => 'AUSSTELLO_CACHE_MAX_LIFETIME',
    ];

    /** Einstellung => Option */
    public const OPTIONS = [
        'backend_url' => 'ausstello_backend_url',
        'timeout' => 'ausstello_timeout',
        'cache_max_lifetime' => 'ausstello_cache_max_lifetime',
        'list_page' => 'ausstello_list_page',
        'prefix_mapping' => 'ausstello_prefix_mapping',
        'extra_pages' => 'ausstello_extra_pages',
        'editor_styles' => 'ausstello_editor_styles',
    ];

    private const DEFAULT_TIMEOUT = 3.0;
    private const DEFAULT_CACHE_MAX_LIFETIME = 300;
    private const PAGE_TYPES = ['list', 'detail'];

    /**
     * @param array<string, mixed> $values Schluessel wie in OPTIONS, dazu list_page_path
     * @param list<string> $locked Einstellungen, die per Konstante festgelegt sind
     */
    public function __construct(
        private readonly array $values = [],
        private readonly array $locked = [],
    ) {
    }

    public static function fromWordPress(): self
    {
        return self::fromLookups(
            static fn (string $option): mixed => get_option($option, null),
            static fn (string $constant): mixed => defined($constant) ? constant($constant) : null,
            static function (int $pageId): ?string {
                if (get_post_status($pageId) !== 'publish') {
                    return null;
                }
                // Startseite als Listen-Seite: ihre Adresse ist /, nicht ihr Slug.
                if (get_option('show_on_front') === 'page' && (int) get_option('page_on_front') === $pageId) {
                    return '/';
                }

                return get_page_uri($pageId) ?: null;
            },
        );
    }

    /**
     * Baut die Einstellungen aus austauschbaren Quellen (fuer Tests ohne WordPress).
     *
     * @param callable(string): mixed $option Wert einer Option oder null
     * @param callable(string): mixed $constant Wert einer Konstante oder null, wenn nicht definiert
     * @param callable(int): ?string $pagePath Pfad einer veroeffentlichten Seite oder null
     */
    public static function fromLookups(callable $option, callable $constant, callable $pagePath): self
    {
        $values = [];
        $locked = [];
        foreach (self::OPTIONS as $key => $optionName) {
            $constantName = self::CONSTANTS[$key] ?? null;
            $fromConstant = $constantName !== null ? $constant($constantName) : null;
            if ($fromConstant !== null) {
                $values[$key] = $fromConstant;
                $locked[] = $key;
                continue;
            }
            $values[$key] = $option($optionName);
        }

        $listPage = self::positiveInt($values['list_page'] ?? null);
        $values['list_page_path'] = $listPage !== null ? $pagePath($listPage) : null;

        return new self($values, $locked);
    }

    public function backendBaseUrl(): string
    {
        $parts = $this->backendUrlParts();
        $host = $parts['host'] ?? '';
        if ($host === '') {
            return '';
        }

        return 'https://' . $host . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    /**
     * Basic-Auth-Zugangsdaten aus der Backend-Adresse, URL-dekodiert.
     *
     * @return array{0: string, 1: string}|null null ohne Benutzer in der Adresse
     */
    public function backendCredentials(): ?array
    {
        $parts = $this->backendUrlParts();
        $user = $parts['user'] ?? '';
        if ($user === '') {
            return null;
        }

        return [rawurldecode($user), rawurldecode($parts['pass'] ?? '')];
    }

    public function backendHost(): string
    {
        return (string) ($this->backendUrlParts()['host'] ?? '');
    }

    public function timeout(): float
    {
        $timeout = $this->number('timeout');

        return $timeout !== null && $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT;
    }

    /**
     * Obergrenze fuer den Frisch-Cache in Sekunden; 0 heisst kein Frisch-Cache.
     */
    public function cacheMaxLifetime(): int
    {
        $lifetime = $this->number('cache_max_lifetime');

        return $lifetime === null ? self::DEFAULT_CACHE_MAX_LIFETIME : max(0, (int) $lifetime);
    }

    public function isLocked(string $key): bool
    {
        return in_array($key, $this->locked, true);
    }

    /**
     * Pfad der Listen-Seite ohne Schraegstrich am Ende (Startseite: /); geht als
     * base an Detail-Abrufe (Zurueck-Link).
     */
    public function listPagePath(): ?string
    {
        $path = $this->values['list_page_path'] ?? null;
        if (!is_string($path) || trim($path) === '') {
            return null;
        }

        return '/' . trim(trim($path), '/');
    }

    /**
     * Detail-Praefix (immer /x/) und die Detail-Seite, die Termine darunter zeigt.
     *
     * @return array{prefix: string, pageId: int}|null
     */
    public function prefixMapping(): ?array
    {
        $mapping = $this->values['prefix_mapping'] ?? null;
        if (!is_array($mapping)) {
            return null;
        }
        $pageId = self::positiveInt($mapping['pageId'] ?? null);
        $prefix = is_string($mapping['prefix'] ?? null) ? trim(trim($mapping['prefix']), '/') : '';
        if ($pageId === null || $prefix === '') {
            return null;
        }

        return ['prefix' => '/' . $prefix . '/', 'pageId' => $pageId];
    }

    /**
     * Seiten, deren Inhalt der Scanner nicht sieht (Seitenbaukaesten), mit Art.
     * Je Seite zaehlt der erste gueltige Eintrag.
     *
     * @return list<array{pageId: int, type: 'list'|'detail'}>
     */
    public function extraPages(): array
    {
        $entries = $this->values['extra_pages'] ?? null;
        if (!is_array($entries)) {
            return [];
        }

        $pages = [];
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $pageId = self::positiveInt($entry['pageId'] ?? null);
            $type = $entry['type'] ?? null;
            if ($pageId === null || !in_array($type, self::PAGE_TYPES, true) || isset($pages[$pageId])) {
                continue;
            }
            $pages[$pageId] = ['pageId' => $pageId, 'type' => $type];
        }

        return array_values($pages);
    }

    /**
     * Vorschau im Block-Editor mit Stylesheet und Farben des Backends (Vorgabe an).
     * Aus: schlichte Vorschau ohne Backend-CSS - der Ausweg, falls eine Aenderung im
     * Backend-CSS die Vorschau im Editor stoert.
     */
    public function editorStyles(): bool
    {
        $value = $this->values['editor_styles'] ?? null;
        if ($value === null || $value === '') {
            return true;
        }

        return !in_array(is_string($value) ? strtolower(trim($value)) : $value, [false, 0, '0', 'false', 'no', 'off'], true);
    }

    /**
     * @return array{host?: string, port?: int, user?: string, pass?: string}
     */
    private function backendUrlParts(): array
    {
        $url = $this->values['backend_url'] ?? '';
        $parts = is_string($url) ? parse_url(trim($url)) : false;

        return is_array($parts) ? $parts : [];
    }

    /**
     * Zahl aus Option oder Konstante; leer oder kein Zahlwert heisst Vorgabe.
     */
    private function number(string $key): ?float
    {
        $value = $this->values[$key] ?? null;

        return is_int($value) || is_float($value) || (is_string($value) && is_numeric(trim($value)))
            ? (float) $value
            : null;
    }

    private static function positiveInt(mixed $value): ?int
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $int = (int) $value;

            return $int > 0 ? $int : null;
        }

        return null;
    }
}

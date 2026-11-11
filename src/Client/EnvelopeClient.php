<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Client;

use Werkraum\Ausstello\Config\Settings;

/**
 * Holt den Envelope (Port von TYPO3 EnvelopeClient). Frische Antworten werden
 * hoechstens cacheMaxLifetime Sekunden gehalten, eine veraltete Kopie einen Tag -
 * faellt das Backend aus, zeigt die Seite lieber den Stand von vor einer Stunde
 * als nichts.
 */
final readonly class EnvelopeClient
{
    private const STALE_LIFETIME = 86400;
    private const BACKOFF = 30;
    private const NOT_FOUND = ['version' => 2, 'status' => 404, 'html' => '', 'head' => [], 'assets' => [], 'cache' => ['maxAge' => 60]];
    private const BASE_PATH = '/einbettung/v2/';

    public function __construct(
        private HttpFetcher $http,
        private Cache $cache,
        private Log $log,
        private Settings $settings,
    ) {
    }

    /**
     * @param array<string, mixed> $query
     */
    public function envelope(string $path, array $query = []): Envelope
    {
        $url = $this->url($path, $query);
        if ($url === null) {
            return Envelope::unavailable();
        }
        $key = sha1($url);

        $fresh = $this->cache->get('fresh_' . $key);
        if (is_array($fresh)) {
            if (($fresh['__unavailable'] ?? false) === true) {
                return Envelope::unavailable();
            }
            if (($envelope = Envelope::fromArray($fresh)) !== null) {
                return $envelope;
            }
        }

        $response = $this->load($url);
        if ($response !== null) {
            [$httpStatus, $data] = $response;
            $envelope = $data !== null ? Envelope::fromArray($data) : null;
            if ($data !== null && $envelope !== null) {
                $this->storeFresh($key, $data, $envelope->maxAge);
                // Nur echte Treffer ohne Besucherfilter und ohne Blaettern als veraltete Kopie
                // halten, sonst fuellen fremde oder beliebig kombinierte URLs den Cache einen Tag
                if ($envelope->status === 200 && self::keepsStale($query)) {
                    $this->cache->set('stale_' . $key, $data, self::STALE_LIFETIME);
                }

                return $envelope;
            }
            if ($httpStatus === 404 || $httpStatus === 400) {
                // Kein Envelope, sondern ein fremder 404/400: meist eine falsche Backend-Adresse
                $this->log->warning('Backend antwortet ohne Envelope, als nicht gefunden behandelt (Backend-Adresse pruefen)', ['url' => $url, 'status' => $httpStatus]);
                $notFound = Envelope::notFound();
                $this->storeFresh($key, self::NOT_FOUND, $notFound->maxAge);

                return $notFound;
            }
            $this->log->warning('Antwort ist kein gueltiger Envelope', ['url' => $url, 'status' => $httpStatus]);
        }

        // Ausfall: kurz merken, damit nicht jede Anfrage das volle Zeitlimit abwartet
        $stale = $this->cache->get('stale_' . $key);
        if (is_array($stale) && ($envelope = Envelope::fromArray($stale)) !== null) {
            $this->log->warning('Backend nicht erreichbar, veraltete Kopie ausgeliefert', ['url' => $url]);
            $this->cache->set('fresh_' . $key, $stale, self::BACKOFF);

            return $envelope;
        }

        $this->log->error('Backend nicht erreichbar, keine Kopie vorhanden', ['url' => $url]);
        $this->cache->set('fresh_' . $key, ['__unavailable' => true], self::BACKOFF);

        return Envelope::unavailable();
    }

    /**
     * Fuer sitemap und optionen - einfaches JSON ohne Envelope.
     *
     * @return array<mixed>|null
     */
    public function json(string $path): ?array
    {
        $url = $this->url($path, []);
        if ($url === null) {
            return null;
        }
        $key = 'json_' . sha1($url);
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return ($cached['__unavailable'] ?? false) === true ? null : $cached;
        }
        $response = $this->load($url);
        if ($response === null || $response[0] !== 200 || $response[1] === null) {
            $this->log->warning('JSON-Abruf fehlgeschlagen', ['url' => $url, 'status' => $response[0] ?? null]);
            // Wie beim Envelope: kurz merken, damit nicht jede Anfrage das Zeitlimit abwartet
            $this->cache->set($key, ['__unavailable' => true], self::BACKOFF);

            return null;
        }
        // Nie laenger als die eingestellte Obergrenze
        $this->cache->set($key, $response[1], $this->settings->cacheMaxLifetime());

        return $response[1];
    }

    /**
     * @param array<string, mixed> $query
     */
    private static function keepsStale(array $query): bool
    {
        if (!empty($query['filter'])) {
            return false;
        }
        $page = $query['page'] ?? null;

        return $page === null || $page === '' || (is_scalar($page) && (string) $page === '1');
    }

    /**
     * @param array<mixed> $data
     */
    private function storeFresh(string $key, array $data, int $maxAge): void
    {
        $this->cache->set('fresh_' . $key, $data, min($maxAge, $this->settings->cacheMaxLifetime()));
    }

    /**
     * @param array<string, mixed> $query
     */
    private function url(string $path, array $query): ?string
    {
        $base = $this->settings->backendBaseUrl();
        if ($base === '') {
            $this->log->error('Backend-Adresse ist nicht eingestellt');

            return null;
        }
        $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $base . self::BASE_PATH . ltrim($path, '/') . ($queryString !== '' ? '?' . $queryString : '');
    }

    /**
     * @return array{0: int, 1: array<mixed>|null}|null null bei Netzwerkfehler oder 5xx
     */
    private function load(string $url): ?array
    {
        try {
            $result = $this->http->fetch($url, $this->settings->timeout(), $this->settings->backendCredentials());
        } catch (FetchFailed $exception) {
            $this->log->warning('Abruf fehlgeschlagen', ['url' => $url, 'error' => $exception->getMessage()]);

            return null;
        }
        if ($result->status >= 500) {
            return null;
        }
        try {
            $data = json_decode($result->body, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [$result->status, null];
        }

        return [$result->status, is_array($data) ? $data : null];
    }
}

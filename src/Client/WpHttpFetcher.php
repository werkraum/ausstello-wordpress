<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Client;

/**
 * Abruf ueber die WordPress-HTTP-API. TLS wird immer geprueft, Weiterleitungen
 * nicht verfolgt und keine Header des Besuchers weitergereicht - der Abruf ist
 * ein reiner Server-zu-Server-Aufruf.
 */
final readonly class WpHttpFetcher implements HttpFetcher
{
    private const CONNECT_TIMEOUT = 2.0;

    public function __construct(private string $version)
    {
    }

    public function fetch(string $url, float $timeout, ?array $basicAuth = null): FetchResult
    {
        $headers = ['Accept' => 'application/json'];
        if ($basicAuth !== null) {
            $headers['Authorization'] = 'Basic ' . base64_encode($basicAuth[0] . ':' . $basicAuth[1]);
        }

        // Die HTTP-API kennt kein Verbindungs-Zeitlimit; ueber http_api_curl nur fuer
        // genau diesen Abruf setzen (Spike, docs/spike-wordpress-mechanik.md).
        $connectTimeoutMs = self::connectTimeoutMs($timeout);
        $setConnectTimeout = static function (mixed $handle, mixed $args, mixed $requestUrl) use ($url, $connectTimeoutMs): void {
            if ($requestUrl === $url && $handle instanceof \CurlHandle) {
                curl_setopt($handle, CURLOPT_CONNECTTIMEOUT_MS, $connectTimeoutMs);
            }
        };
        add_action('http_api_curl', $setConnectTimeout, 10, 3);
        try {
            $response = wp_remote_get($url, [
                'timeout' => $timeout,
                'redirection' => 0,
                'sslverify' => true,
                'user-agent' => 'ausstello-wordpress/' . $this->version,
                'headers' => $headers,
            ]);
        } finally {
            remove_action('http_api_curl', $setConnectTimeout, 10);
        }

        if ($response instanceof \WP_Error) {
            throw new FetchFailed($response->get_error_message());
        }

        return new FetchResult((int) wp_remote_retrieve_response_code($response), wp_remote_retrieve_body($response));
    }

    public static function connectTimeoutMs(float $timeout): int
    {
        return (int) round(min(self::CONNECT_TIMEOUT, $timeout) * 1000);
    }
}

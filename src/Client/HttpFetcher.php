<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Client;

interface HttpFetcher
{
    /**
     * @param array{0: string, 1: string}|null $basicAuth Benutzer und Passwort fuer HTTP Basic Auth
     * @throws FetchFailed bei Netzwerkfehler oder Zeitueberschreitung
     */
    public function fetch(string $url, float $timeout, ?array $basicAuth = null): FetchResult;
}

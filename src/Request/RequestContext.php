<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

/**
 * Was die aktuelle Anfrage fuer ausstello ausmacht, ohne WordPress gelesen.
 */
final readonly class RequestContext
{
    /**
     * @param string $path Pfad aus der Adresse, roh (URL-kodiert), ohne Query
     * @param array<string, mixed> $get Query-Parameter, ohne die Slashes von wp_magic_quotes
     * @param string $termin Query-Var ausstello_termin ('' ohne)
     */
    public function __construct(
        public string $path,
        public array $get = [],
        public string $termin = '',
    ) {
    }

    public static function fromGlobals(string $termin = ''): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) parse_url($uri, PHP_URL_PATH);
        // WordPress versieht $_GET mit Slashes (wp_magic_quotes)
        return new self($path !== '' ? $path : '/', wp_unslash($_GET), $termin);
    }

    /**
     * Letztes Segment des rohen Pfads, dekodiert. Die Rewrite-Regel liefert bei
     * "abc%0A" die Query-Var "abc" ($ passt vor einem Zeilenumbruch, Spike
     * Abschnitt 4) - die Pruefung muss deshalb am Pfad selbst ansetzen.
     */
    public function lastSegment(): string
    {
        $path = rtrim($this->path, '/');
        $pos = strrpos($path, '/');

        return rawurldecode($pos === false ? $path : substr($path, $pos + 1));
    }

    /**
     * Pfad als base fuer die Liste (ohne Schraegstrich am Ende).
     */
    public function basePath(): string
    {
        return ListQueryBuilder::withoutTrailingSlash($this->path);
    }
}

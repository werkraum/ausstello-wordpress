<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

/**
 * Die aufgerufene Seite, wie Prefetch sie braucht.
 *
 * @phpstan-type RegistryEntry array{path: string, list: bool, teaser: bool, detail: bool}
 */
final readonly class PageInfo
{
    /**
     * @param string $url Permalink (Canonical der Seite)
     * @param array{path: string, list: bool, teaser: bool, detail: bool}|null $registryEntry Eintrag der Registry (inkl. "Weitere ausstello-Seiten")
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $content,
        public string $url,
        public ?array $registryEntry = null,
    ) {
    }
}

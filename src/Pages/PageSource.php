<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Pages;

/**
 * Lesezugriff auf Seiten fuer die Registry (in Tests ersetzbar).
 */
interface PageSource
{
    /**
     * Veroeffentlichte Seiten, deren Inhalt ausstello-Elemente enthalten kann
     * (Bloecke, Shortcodes oder wiederverwendbare Bloecke). Der Scanner prueft genau.
     *
     * @return list<array{id: int, content: string}>
     */
    public function candidatePages(): array;

    /**
     * @return array{id: int, content: string}|null null, wenn nicht (mehr) veroeffentlicht
     */
    public function publishedPage(int $id): ?array;

    /**
     * Pfad der Seite wie in ihrer Adresse, ohne Schraegstrich am Ende; Startseite "/".
     */
    public function path(int $id): string;
}

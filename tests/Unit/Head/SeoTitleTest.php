<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Head;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Head\SeoTitle;

final class SeoTitleTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function titles(): iterable
    {
        yield 'Vorlage Titel - Website' => ['Termin - Gartenschau', 'Termin', 'Rosenfuehrung', 'Rosenfuehrung - Gartenschau'];
        yield 'anderes Trennzeichen' => ['Termin | Gartenschau', 'Termin', 'Rosenfuehrung', 'Rosenfuehrung | Gartenschau'];
        yield 'Website vorne' => ['Gartenschau » Termin', 'Termin', 'Rosenfuehrung', 'Gartenschau » Rosenfuehrung'];
        yield 'nur erster Treffer' => ['Termin - Termin-Portal', 'Termin', 'Rosenfuehrung', 'Rosenfuehrung - Termin-Portal'];
        yield 'Seite 2 der Liste' => ['Veranstaltungen - Gartenschau', 'Veranstaltungen', 'Veranstaltungen – Seite 2', 'Veranstaltungen – Seite 2 - Gartenschau'];
        yield 'eigener SEO-Titel ohne Seitennamen' => ['Alle Termine der Gartenschau', 'Termin', 'Rosenfuehrung', 'Rosenfuehrung'];
        yield 'Seitenname nur als Wortteil' => ['Termine - Gartenschau', 'Termin', 'Rosenfuehrung', 'Rosenfuehrung'];
        yield 'Sonderzeichen im Seitennamen' => ['Kinder (3+) / Familie - Gartenschau', 'Kinder (3+) / Familie', 'Rosenfuehrung', 'Rosenfuehrung - Gartenschau'];
        yield 'leerer SEO-Titel' => ['', 'Termin', 'Rosenfuehrung', 'Rosenfuehrung'];
        yield 'leerer Seitentitel' => ['Gartenschau', '', 'Rosenfuehrung', 'Rosenfuehrung'];
        yield 'Umlaute' => ['Für Kinder – Gartenschau', 'Für Kinder', 'Für Kinder – Seite 2', 'Für Kinder – Seite 2 – Gartenschau'];
    }

    #[DataProvider('titles')]
    public function test_merge_replacesPageNameInSeoTitle(string $seoTitle, string $pageTitle, string $title, string $expected): void
    {
        self::assertSame($expected, SeoTitle::merge($seoTitle, $pageTitle, $title));
    }
}

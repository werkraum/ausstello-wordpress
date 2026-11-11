<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Head;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Head\UrlHeadRules;

/**
 * Kopf fuer Listen, deren Envelope vor der Ausgabe nicht bekannt ist
 * (Seitenbaukasten): Regeln allein aus der Adresse, wie ListHeadBuilder im Backend.
 */
final class UrlHeadRulesTest extends TestCase
{
    private const CANONICAL = 'https://t.example/baukasten';

    public function test_plainListChangesNothing(): void
    {
        $state = UrlHeadRules::forList([], self::CANONICAL, 'Baukasten');

        self::assertNull($state->robots);
        self::assertNull($state->title);
        self::assertSame(self::CANONICAL, $state->canonical);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function visitorFilters(): iterable
    {
        yield 'Suche' => [['filter' => ['query' => 'a']]];
        yield 'Datum' => [['filter' => ['startDate' => '2030-05-01']]];
        yield 'Tag als Liste' => [['filter' => ['tags' => ['3']]]];
        yield 'Ort als Einzelwert' => [['filter' => ['locations' => '4']]];
        yield 'mit Seite' => [['filter' => ['query' => 'a'], 'page' => '3']];
    }

    /**
     * @param array<string, mixed> $get
     */
    #[DataProvider('visitorFilters')]
    public function test_visitorFilterIsNoindexWithThePageAsCanonical(array $get): void
    {
        $state = UrlHeadRules::forList($get, self::CANONICAL, 'Baukasten');

        self::assertSame('noindex,follow', $state->robots);
        self::assertSame(self::CANONICAL, $state->canonical);
        self::assertNull($state->title);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function noVisitorFilters(): iterable
    {
        yield 'leere Suche' => [['filter' => ['query' => '  ']]];
        yield 'leere Liste' => [['filter' => ['tags' => []]]];
        yield 'unbekannter Schluessel' => [['filter' => ['foo' => 'x']]];
        yield 'keine Ids' => [['filter' => ['tags' => ['abc', '0', '-1']]]];
        yield 'kein Array' => [['filter' => 'x']];
        yield 'leer' => [['filter' => []]];
    }

    /**
     * @param array<string, mixed> $get
     */
    #[DataProvider('noVisitorFilters')]
    public function test_filterTheBackendIgnoresIsNoFilter(array $get): void
    {
        self::assertNull(UrlHeadRules::forList($get, self::CANONICAL, 'Baukasten')->robots);
    }

    public function test_laterPageGetsItsOwnCanonicalAndTitleSuffix(): void
    {
        $state = UrlHeadRules::forList(['page' => '2'], self::CANONICAL, 'Baukasten');

        self::assertSame(self::CANONICAL . '?page=2', $state->canonical);
        self::assertSame('Baukasten – Seite 2', $state->title);
        self::assertNull($state->robots);
    }

    public function test_pageWithLeadingZeroAndInvalidPages(): void
    {
        self::assertSame(self::CANONICAL . '?page=2', UrlHeadRules::forList(['page' => '02'], self::CANONICAL, 'B')->canonical);
        self::assertSame(self::CANONICAL, UrlHeadRules::forList(['page' => '1'], self::CANONICAL, 'B')->canonical);
        self::assertSame(self::CANONICAL, UrlHeadRules::forList(['page' => '10001'], self::CANONICAL, 'B')->canonical);
        self::assertNull(UrlHeadRules::forList(['page' => 'abc'], self::CANONICAL, 'B')->title);
    }

    public function test_laterPageWithoutPageTitleKeepsTheTitle(): void
    {
        self::assertNull(UrlHeadRules::forList(['page' => '2'], self::CANONICAL, '')->title);
    }

    public function test_canonicalForKeepsTheResult(): void
    {
        $state = UrlHeadRules::forList(['page' => '2'], self::CANONICAL, 'B');

        self::assertSame(self::CANONICAL . '?page=2', $state->canonicalFor(self::CANONICAL, ['page' => '2']));
        self::assertNull($state->canonicalFor(null, ['page' => '2']));
    }
}

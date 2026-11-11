<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Routing\DetailRoutes;

final class DetailRoutesTest extends TestCase
{
    private const QUERY = 'index.php?page_id=%d&ausstello_termin=$matches[1]';

    public function test_oneRulePerDetailPage(): void
    {
        $routes = DetailRoutes::rules([4 => '/veranstaltungen/detail', 9 => '/baukasten-termin'], null);

        self::assertSame([
            '^veranstaltungen/detail/([A-Za-z0-9-]{1,200})$' => sprintf(self::QUERY, 4),
            '^baukasten-termin/([A-Za-z0-9-]{1,200})$' => sprintf(self::QUERY, 9),
        ], $routes);
    }

    public function test_prefixRuleInAddition(): void
    {
        $routes = DetailRoutes::rules([4 => '/veranstaltungen/detail'], ['prefix' => '/veranstaltungen/', 'pageId' => 4]);

        self::assertSame([
            '^veranstaltungen/detail/([A-Za-z0-9-]{1,200})$' => sprintf(self::QUERY, 4),
            '^veranstaltungen/([A-Za-z0-9-]{1,200})$' => sprintf(self::QUERY, 4),
        ], $routes);
    }

    public function test_prefixForANonDetailPageStillRoutesThere(): void
    {
        // Praefix-Seite muss nicht im Scanner auftauchen (z. B. Baukasten ohne Eintrag)
        self::assertSame(['^termine/([A-Za-z0-9-]{1,200})$' => sprintf(self::QUERY, 7)], DetailRoutes::rules([], ['prefix' => '/termine/', 'pageId' => 7]));
    }

    public function test_prefixSameAsDetailPageGivesOneRule(): void
    {
        self::assertCount(1, DetailRoutes::rules([4 => '/termine'], ['prefix' => '/termine/', 'pageId' => 4]));
    }

    public function test_regexSpecialCharactersAreEscaped(): void
    {
        $routes = DetailRoutes::rules([5 => '/a.b/c+d/e#f'], null);

        self::assertSame(['^a\.b/c\+d/e\#f/([A-Za-z0-9-]{1,200})$'], array_keys($routes));
        self::assertSame(1, preg_match('#' . array_key_first($routes) . '#', 'a.b/c+d/e#f/termin'));
        self::assertSame(0, preg_match('#' . array_key_first($routes) . '#', 'axb/c+d/e#f/termin'));
    }

    public function test_encodedSlugsAreMatchedInTheirDecodedForm(): void
    {
        // WordPress prueft jede Regel auch gegen urldecode() des Pfads (WP::parse_request)
        $routes = DetailRoutes::rules([6 => '/m%c3%bcnchen/termin'], null);

        self::assertSame(['^münchen/termin/([A-Za-z0-9-]{1,200})$'], array_keys($routes));
    }

    public function test_frontPageAsDetailPageGivesNoRule(): void
    {
        self::assertSame([], DetailRoutes::rules([2 => '/'], null));
        self::assertSame([], DetailRoutes::rules([2 => ''], ['prefix' => '/', 'pageId' => 2]));
    }

    public function test_rulesMatchOnlyValidSegments(): void
    {
        $regex = '#' . array_key_first(DetailRoutes::rules([4 => '/veranstaltungen/detail'], null)) . '#';

        self::assertSame(1, preg_match($regex, 'veranstaltungen/detail/rosenschnitt-2026'));
        self::assertSame(0, preg_match($regex, 'veranstaltungen/detail/a_b'));
        self::assertSame(0, preg_match($regex, 'veranstaltungen/detail/a/b'));
        self::assertSame(0, preg_match($regex, 'veranstaltungen/detail/' . str_repeat('a', 201)));
        self::assertSame(0, preg_match($regex, 'veranstaltungen/detail'));
    }

    public function test_signatureChangesWithTheRules(): void
    {
        $a = DetailRoutes::signature(DetailRoutes::rules([4 => '/veranstaltungen/detail'], null));
        $b = DetailRoutes::signature(DetailRoutes::rules([4 => '/veranstaltungen/termin'], null));
        $c = DetailRoutes::signature(DetailRoutes::rules([4 => '/veranstaltungen/detail'], ['prefix' => '/veranstaltungen/', 'pageId' => 4]));

        self::assertNotSame($a, $b);
        self::assertNotSame($a, $c);
        self::assertSame($a, DetailRoutes::signature(DetailRoutes::rules([4 => '/veranstaltungen/detail'], null)));
    }
}

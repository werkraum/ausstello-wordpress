<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Routing;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Routing\SlashPolicy;

/**
 * Reine Zielberechnung der Schraegstrich-Regel (Review Focus: offene Weiterleitung,
 * Weiterleitungsschleifen).
 */
final class SlashPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function targets(): iterable
    {
        yield 'Liste mit Schraegstrich' => ['/veranstaltungen/', '/veranstaltungen'];
        yield 'Query bleibt' => ['/veranstaltungen/?page=2&filter%5Btags%5D%5B%5D=1', '/veranstaltungen?page=2&filter%5Btags%5D%5B%5D=1'];
        yield 'Detail' => ['/veranstaltungen/detail/rosen-2026/', '/veranstaltungen/detail/rosen-2026'];
        yield 'mehrere Schraegstriche am Ende' => ['/veranstaltungen///', '/veranstaltungen'];
        yield 'kodierter Pfad bleibt kodiert' => ['/m%C3%BCnchen/', '/m%C3%BCnchen'];
        yield 'Startseite' => ['/', null];
        yield 'Startseite mit Query' => ['/?page=2', null];
        yield 'ohne Schraegstrich' => ['/veranstaltungen', null];
        yield 'ohne Schraegstrich mit Query' => ['/veranstaltungen?page=2', null];
        yield 'leer' => ['', null];
        yield 'Query mit Schraegstrich zaehlt nicht' => ['/veranstaltungen?x=/', null];
        yield 'fremder Host' => ['//evil.example/', null];
        yield 'fremder Host tiefer' => ['//evil.example/veranstaltungen/', null];
        yield 'Backslash' => ['/\\evil.example/', null];
        yield 'kodierte Schraegstriche' => ['/%2F%2Fevil.example/', null];
        yield 'kodierter Backslash' => ['/%5Cevil.example/', null];
        yield 'gemischt kodiert' => ['/%2f/evil.example/', null];
        yield 'absolute Adresse' => ['https://evil.example/', null];
        yield 'Steuerzeichen' => ["/veranstaltungen\r\nLocation: x/", null];
        yield 'kodiertes Steuerzeichen' => ['/veranstaltungen%0d%0a/', null];
    }

    #[DataProvider('targets')]
    public function test_redirectTarget(string $requestUri, ?string $expected): void
    {
        self::assertSame($expected, SlashPolicy::redirectTarget($requestUri));
    }

    public function test_targetNeverEndsWithASlashSoThereIsNoSecondRedirect(): void
    {
        foreach (self::targets() as [$uri]) {
            $target = SlashPolicy::redirectTarget($uri);
            if ($target !== null) {
                self::assertNull(SlashPolicy::redirectTarget($target), $uri);
            }
        }
    }

    public function test_untrailing(): void
    {
        self::assertSame('https://k.example/veranstaltungen', SlashPolicy::untrailing('https://k.example/veranstaltungen/'));
        self::assertSame('https://k.example/veranstaltungen?x=1', SlashPolicy::untrailing('https://k.example/veranstaltungen/?x=1'));
        self::assertSame('https://k.example/veranstaltungen#a', SlashPolicy::untrailing('https://k.example/veranstaltungen/#a'));
        self::assertSame('https://k.example/', SlashPolicy::untrailing('https://k.example/'));
        self::assertSame('https://k.example', SlashPolicy::untrailing('https://k.example'));
    }
}

<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Admin;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Admin\BackendUrlField;

final class BackendUrlFieldTest extends TestCase
{
    public function test_display_neverShowsPassword(): void
    {
        self::assertSame('https://stage%40w@backend.example:8443', BackendUrlField::display('https://stage%40w:geh%23eim@backend.example:8443/pfad'));
        self::assertSame('https://backend.example', BackendUrlField::display('https://backend.example'));
        self::assertSame('', BackendUrlField::display(''));
        self::assertTrue(BackendUrlField::hasPassword('https://u:p@backend.example'));
        self::assertFalse(BackendUrlField::hasPassword('https://u@backend.example'));
    }

    /**
     * @return iterable<string, array{string, string, bool, string, string}>
     */
    public static function combinations(): iterable
    {
        $stored = 'https://stage:alt%23pw@backend.example';
        yield 'leeres Passwortfeld behaelt das gespeicherte' => ['https://stage@backend.example', '', false, $stored, $stored];
        yield 'Anzeige mit leerem Passwort zurueckgeschickt' => ['https://stage:@backend.example', '', false, $stored, $stored];
        yield 'neues Passwort wird kodiert' => ['https://stage@backend.example', 'neu#pw ä', false, $stored, 'https://stage:neu%23pw%20%C3%A4@backend.example'];
        yield 'Passwort entfernen' => ['https://stage@backend.example', '', true, $stored, 'https://stage@backend.example'];
        yield 'anderer Benutzer bekommt das alte Passwort nicht' => ['https://andere@backend.example', '', false, $stored, 'https://andere@backend.example'];
        yield 'anderer Host bekommt das alte Passwort nicht' => ['https://stage@neu.example', '', false, $stored, 'https://stage@neu.example'];
        yield 'Passwort direkt in der Adresse' => ['https://stage:direkt@backend.example', '', false, $stored, 'https://stage:direkt@backend.example'];
        yield 'ohne Benutzer kein Passwort' => ['https://backend.example', 'pw', false, '', 'https://backend.example'];
        yield 'immer https, Pfad faellt weg, Port bleibt' => ['http://backend.example:8443/einbettung/v2', '', false, '', 'https://backend.example:8443'];
        yield 'ohne Schema' => ['backend.example', '', false, '', 'https://backend.example'];
        yield 'leer' => ['', 'pw', false, $stored, ''];
        yield 'kein Host' => ['https://', '', false, $stored, ''];
    }

    #[DataProvider('combinations')]
    public function test_combine(string $url, string $password, bool $remove, string $stored, string $expected): void
    {
        self::assertSame($expected, BackendUrlField::combine($url, $password, $remove, $stored));
    }
}

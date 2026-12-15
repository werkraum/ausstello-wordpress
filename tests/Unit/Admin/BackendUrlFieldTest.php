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

    public function test_displayHostAndUser_splitTheStoredAddress(): void
    {
        $stored = 'https://stage%40w:geh%23eim@backend.example:8443';
        self::assertSame('https://backend.example:8443', BackendUrlField::displayHost($stored));
        self::assertSame('stage@w', BackendUrlField::user($stored));
        self::assertSame('', BackendUrlField::user('https://backend.example'));
        self::assertSame('', BackendUrlField::displayHost(''));
    }

    /**
     * @return iterable<string, array{string, bool, string, string, string, string}>
     */
    public static function forms(): iterable
    {
        $stored = 'https://stage:alt%23pw@backend.example';
        yield 'ohne Haken keine Zugangsdaten' => ['https://backend.example', false, 'stage', 'neu', $stored, 'https://backend.example'];
        yield 'Haken weg loescht gespeicherte Zugangsdaten' => ['https://backend.example', false, '', '', $stored, 'https://backend.example'];
        yield 'Zugangsdaten in der Adresse gelten auch ohne Haken' => ['https://stage:direkt@backend.example', false, '', '', '', 'https://stage:direkt@backend.example'];
        yield 'Benutzer und Passwort aus den Feldern' => ['https://backend.example', true, 'stage@w', 'neu#pw', '', 'https://stage%40w:neu%23pw@backend.example'];
        yield 'leeres Passwortfeld behaelt das gespeicherte' => ['https://backend.example', true, 'stage', '', $stored, $stored];
        yield 'anderer Benutzer bekommt das alte Passwort nicht' => ['https://backend.example', true, 'andere', '', $stored, 'https://andere@backend.example'];
        yield 'anderer Host bekommt das alte Passwort nicht' => ['https://neu.example', true, 'stage', '', $stored, 'https://stage@neu.example'];
        yield 'Haken ohne Benutzer: keine Zugangsdaten' => ['https://backend.example', true, '', 'pw', $stored, 'https://backend.example'];
        yield 'Benutzerfeld geht vor der Adresse' => ['https://alt@backend.example', true, 'stage', '', $stored, $stored];
        yield 'leere Adresse' => ['', true, 'stage', 'pw', $stored, ''];
    }

    #[DataProvider('forms')]
    public function test_fromForm(string $url, bool $auth, string $user, string $password, string $stored, string $expected): void
    {
        self::assertSame($expected, BackendUrlField::fromForm($url, $auth, $user, $password, $stored));
    }

    #[DataProvider('combinations')]
    public function test_combine(string $url, string $password, bool $remove, string $stored, string $expected): void
    {
        self::assertSame($expected, BackendUrlField::combine($url, $password, $remove, $stored));
    }
}

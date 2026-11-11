<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Admin\ShortcodeHistory;

final class ShortcodeHistoryTest extends TestCase
{
    /**
     * @return list<string>
     */
    private static function shortcodes(ShortcodeHistory $history): array
    {
        return array_column($history->entries(), 'shortcode');
    }

    public function test_add_newestFirst_withUserAndTime(): void
    {
        $history = new ShortcodeHistory();
        $history->add('[ausstello_liste]', 3, 1000);
        $history->add('[ausstello_teaser]', 4, 2000);

        self::assertSame(['[ausstello_teaser]', '[ausstello_liste]'], self::shortcodes($history));
        $first = $history->entries()[0];
        self::assertSame(4, $first['userId']);
        self::assertSame(2000, $first['created']);
        self::assertSame('', $first['name']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{12}$/', $first['id']);
    }

    public function test_duplicate_movesUp_noNewEntry_keepsName(): void
    {
        $history = new ShortcodeHistory();
        $history->add('[ausstello_liste]', 3, 1000);
        $id = $history->entries()[0]['id'];
        $history->rename($id, 'Startseite');
        $history->add('[ausstello_teaser]', 3, 2000);
        $history->add('[ausstello_liste]', 5, 3000);

        self::assertSame(['[ausstello_liste]', '[ausstello_teaser]'], self::shortcodes($history));
        self::assertSame('Startseite', $history->entries()[0]['name']);
        self::assertSame(3000, $history->entries()[0]['created']);
        self::assertSame(5, $history->entries()[0]['userId']);
    }

    public function test_unnamedRotateAfter30(): void
    {
        $history = new ShortcodeHistory();
        for ($i = 1; $i <= 31; $i++) {
            $history->add('[ausstello_liste per_page="' . ($i + 9) . '"]', 1, $i);
        }

        self::assertCount(30, $history->entries());
        self::assertNotContains('[ausstello_liste per_page="10"]', self::shortcodes($history), 'aeltester unbenannter faellt weg');
    }

    public function test_namedStay_evenAfter100New(): void
    {
        $history = new ShortcodeHistory();
        $history->add('[ausstello_detail]', 1, 1);
        $history->rename($history->entries()[0]['id'], 'Detail');
        for ($i = 1; $i <= 100; $i++) {
            $history->add('[ausstello_teaser per_page="' . (($i % 24) + 1) . '" locations="' . $i . '"]', 1, $i + 1);
        }

        self::assertContains('[ausstello_detail]', self::shortcodes($history));
        self::assertCount(31, $history->entries(), '30 unbenannte und der benannte');
    }

    public function test_rename_emptyNameMakesUnnamed_unknownIdIgnored(): void
    {
        $history = new ShortcodeHistory();
        $history->add('[ausstello_liste]', 1, 1);
        $id = $history->entries()[0]['id'];

        self::assertTrue($history->rename($id, '  Liste  '));
        self::assertSame('Liste', $history->entries()[0]['name']);
        self::assertTrue($history->rename($id, ''));
        self::assertSame('', $history->entries()[0]['name']);
        self::assertFalse($history->rename('000000000000', 'x'));
    }

    public function test_rename_limitsLength_stripsTags(): void
    {
        $history = new ShortcodeHistory();
        $history->add('[ausstello_liste]', 1, 1);
        $history->rename($history->entries()[0]['id'], '<b>' . str_repeat('ä', 200) . '</b>');

        self::assertSame(str_repeat('ä', 80), $history->entries()[0]['name']);
    }

    public function test_delete(): void
    {
        $history = new ShortcodeHistory();
        $history->add('[ausstello_liste]', 1, 1);
        $history->add('[ausstello_teaser]', 1, 2);

        self::assertTrue($history->delete($history->entries()[1]['id']));
        self::assertSame(['[ausstello_teaser]'], self::shortcodes($history));
        self::assertFalse($history->delete('000000000000'));
    }

    public function test_roundTrip_andBrokenData(): void
    {
        $history = new ShortcodeHistory();
        $history->add('[ausstello_liste]', 1, 1);

        self::assertEquals($history, ShortcodeHistory::fromArray($history->toArray()));
        self::assertSame([], ShortcodeHistory::fromArray('kaputt')->entries());
        self::assertSame([], ShortcodeHistory::fromArray([['shortcode' => 3], 'x', ['id' => 'a']])->entries());
    }
}

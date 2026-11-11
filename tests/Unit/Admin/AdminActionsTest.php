<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Admin;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Admin\AdminActions;
use Werkraum\Ausstello\Admin\ShortcodeHistory;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class AdminActionsTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $options = [];
    private int $flushed = 0;
    /** @var list<string> */
    private array $nonces = [];
    private bool $allowed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Functions\stubEscapeFunctions();
        Functions\stubTranslationFunctions();
        Functions\when('get_option')->alias(fn (string $name, mixed $default = false): mixed => $this->options[$name] ?? $default);
        Functions\when('update_option')->alias(function (string $name, mixed $value): bool {
            $this->options[$name] = $value;

            return true;
        });
        Functions\when('current_user_can')->alias(fn (): bool => $this->allowed);
        Functions\when('check_admin_referer')->alias(function (string $action): int {
            $this->nonces[] = $action;

            return 1;
        });
        Functions\when('wp_die')->alias(static function (): never {
            throw new \RuntimeException('wp_die');
        });
        Functions\when('get_current_user_id')->justReturn(7);
        Functions\when('admin_url')->alias(static fn (string $path): string => 'https://site.example/wp-admin/' . $path);
        Functions\when('add_query_arg')->alias(static fn (array $args, string $url): string => $url . ($args === [] ? '' : '&' . http_build_query($args)));
    }

    private function actions(): AdminActions
    {
        return new AdminActions(function (): void {
            $this->flushed++;
        });
    }

    public function test_generate_canonicalShortcodeIntoHistory(): void
    {
        $url = $this->actions()->generate([
            'type' => 'list',
            'per_page' => '20',
            'hide_filterbar' => '1',
            'preset' => [
                'tags' => ['ids' => ['7', '3', 'x'], 'and' => '1'],
                'primary_category' => ['exclude' => ['1']],
            ],
        ]);

        $entries = ShortcodeHistory::fromArray($this->options[ShortcodeHistory::OPTION])->entries();
        self::assertSame('[ausstello_liste per_page="20" filterbar="0" tags="7,3" tags_conjunction="and" exclude_primary_category="1"]', $entries[0]['shortcode']);
        self::assertSame(7, $entries[0]['userId']);
        self::assertSame(['generate' => 'ausstello_shortcode_generate'], ['generate' => $this->nonces[0]]);
        self::assertStringEndsWith('admin.php?page=ausstello&entry=' . $entries[0]['id'], $url);
    }

    public function test_generate_teaserIgnoresFilterbar_detailHasNoSettings(): void
    {
        $this->actions()->generate(['type' => 'teaser', 'per_page' => '3', 'hide_filterbar' => '1']);
        $this->actions()->generate(['type' => 'detail', 'per_page' => '30', 'preset' => ['tags' => ['ids' => ['3']]]]);
        $this->actions()->generate(['type' => 'unsinn']);

        self::assertSame(['[ausstello_liste]', '[ausstello_detail]', '[ausstello_teaser]'], array_column($this->options[ShortcodeHistory::OPTION], 'shortcode'));
    }

    public function test_renameAndDelete(): void
    {
        $this->actions()->generate(['type' => 'list']);
        $id = ShortcodeHistory::idFor('[ausstello_liste]');

        $this->actions()->rename(['id' => $id, 'name' => 'Startseite']);
        self::assertSame('Startseite', $this->options[ShortcodeHistory::OPTION][0]['name']);

        $this->actions()->delete(['id' => $id]);
        self::assertSame([], $this->options[ShortcodeHistory::OPTION]);
        self::assertSame(['ausstello_shortcode_generate', 'ausstello_shortcode_rename', 'ausstello_shortcode_delete'], $this->nonces);
    }

    public function test_flush(): void
    {
        $url = $this->actions()->flush();

        self::assertSame(1, $this->flushed);
        self::assertSame(['ausstello_flush_cache'], $this->nonces);
        self::assertStringContainsString('page=ausstello-einstellungen&ausstello_notice=cache', $url);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function actionNames(): iterable
    {
        yield 'flush' => ['flush'];
        yield 'generate' => ['generate'];
        yield 'rename' => ['rename'];
        yield 'delete' => ['delete'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('actionNames')]
    public function test_withoutRight_nothingHappens(string $method): void
    {
        $this->allowed = false;
        $this->options[ShortcodeHistory::OPTION] = [['id' => 'abc', 'shortcode' => '[ausstello_liste]', 'name' => '', 'userId' => 1, 'created' => 1]];

        try {
            $this->actions()->{$method}(['id' => 'abc', 'name' => 'x', 'type' => 'list']);
            self::fail('wp_die erwartet');
        } catch (\RuntimeException $e) {
            self::assertSame('wp_die', $e->getMessage());
        }
        self::assertSame(0, $this->flushed);
        self::assertSame([['id' => 'abc', 'shortcode' => '[ausstello_liste]', 'name' => '', 'userId' => 1, 'created' => 1]], $this->options[ShortcodeHistory::OPTION]);
    }

    public function test_capabilities(): void
    {
        self::assertSame('manage_options', AdminActions::CAPABILITIES[AdminActions::FLUSH]);
        self::assertSame('edit_pages', AdminActions::CAPABILITIES[AdminActions::GENERATE]);
    }
}

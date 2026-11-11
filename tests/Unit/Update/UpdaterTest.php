<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Update;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Update\Updater;

final class UpdaterTest extends TestCase
{
    public function test_githubReleases_onlyWithZipAsset(): void
    {
        $api = new class () {
            /** @var list<mixed> */
            public array $args = [];

            public function enableReleaseAssets(string $regex, int $preference): void
            {
                $this->args = [$regex, $preference];
            }
        };
        $calls = [];
        $checker = new class ($api) {
            public function __construct(private object $api)
            {
            }

            public function getVcsApi(): object
            {
                return $this->api;
            }
        };

        $result = (new Updater('/x/ausstello/ausstello.php', static function (string $repo, string $file, string $slug) use (&$calls, $checker): object {
            $calls[] = [$repo, $file, $slug];

            return $checker;
        }))->register();

        self::assertSame($checker, $result);
        self::assertSame([['https://github.com/werkraum/ausstello-wordpress/', '/x/ausstello/ausstello.php', 'ausstello']], $calls);
        self::assertSame(['/^ausstello\.zip$/', 2], $api->args, 'nur Releases mit ausstello.zip (REQUIRE_RELEASE_ASSETS)');
        self::assertSame(1, preg_match($api->args[0], 'ausstello.zip'));
        self::assertSame(0, preg_match($api->args[0], 'ausstello-wordpress-1.0.0.zip'));
    }

    public function test_requireReleaseAssets_matchesLibraryConstant(): void
    {
        self::assertSame(\YahnisElsts\PluginUpdateChecker\v5p7\Vcs\Api::REQUIRE_RELEASE_ASSETS, 2);
    }

    public function test_failure_isSilent(): void
    {
        $result = (new Updater('/x/ausstello.php', static function (): object {
            throw new \RuntimeException('kein Netz');
        }))->register();

        self::assertNull($result);
    }
}

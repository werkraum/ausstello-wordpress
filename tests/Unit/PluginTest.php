<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Plugin;
use Werkraum\Ausstello\Routing\Rewrite;

final class PluginTest extends TestCase
{
    protected function tearDown(): void
    {
        Plugin::reset();
        parent::tearDown();
    }

    public function test_pluginFile_definesConstantsAndHooksBoot(): void
    {
        $file = dirname(__DIR__, 2) . '/ausstello.php';
        Functions\expect('register_activation_hook')->once()->with($file, [Rewrite::class, 'activate']);
        Functions\expect('register_deactivation_hook')->once()->with($file, [Rewrite::class, 'deactivate']);

        require_once $file;

        self::assertSame(self::headerVersion(), AUSSTELLO_VERSION);
        self::assertSame(realpath(dirname(__DIR__, 2) . '/ausstello.php'), realpath(AUSSTELLO_FILE));
        self::assertSame(realpath(dirname(__DIR__, 2)) . '/', AUSSTELLO_DIR);
        self::assertNotFalse(has_action('plugins_loaded', [Plugin::class, 'boot']));
    }

    public function test_pluginHeader_matchesVersionConstant(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/ausstello.php');

        // Release-Tags sind x.y.z; Header und Konstante muessen gleich sein (prueft auch release.yml).
        $version = self::headerVersion();
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $version);
        self::assertStringContainsString("define('AUSSTELLO_VERSION', '" . $version . "');", $source);
        self::assertMatchesRegularExpression('/^ \* Update URI:\s+https:\/\/github\.com\/werkraum\/ausstello-wordpress$/m', $source);
    }

    public function test_boot_isIdempotent(): void
    {
        Functions\when('get_option')->justReturn(null);
        Functions\when('is_admin')->justReturn(true);
        Functions\expect('add_shortcode')->times(3);

        Plugin::boot();
        $first = Plugin::instance();
        Plugin::boot();

        self::assertInstanceOf(Plugin::class, $first);
        self::assertSame($first, Plugin::instance());
    }

    private static function headerVersion(): string
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/ausstello.php');
        self::assertMatchesRegularExpression('/^ \* Version:\s+(\S+)$/m', $source);
        preg_match('/^ \* Version:\s+(\S+)$/m', $source, $m);

        return $m[1];
    }
}

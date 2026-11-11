<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Config;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class SettingsTest extends TestCase
{
    // --- Backend-Adresse und Basic Auth (portiert aus TYPO3 ExtensionSettingsTest) ---

    public function test_readsBasicAuthCredentialsFromTheBackendUrl(): void
    {
        $settings = new Settings(['backend_url' => 'https://lukas:geh%23eim@b.example']);

        self::assertSame(['lukas', 'geh#eim'], $settings->backendCredentials());
    }

    public function test_userWithoutPasswordGivesAnEmptyPassword(): void
    {
        $settings = new Settings(['backend_url' => 'https://lukas@b.example']);

        self::assertSame(['lukas', ''], $settings->backendCredentials());
    }

    public function test_noCredentialsWithoutUserInTheBackendUrl(): void
    {
        self::assertNull((new Settings(['backend_url' => 'https://b.example']))->backendCredentials());
    }

    public function test_noCredentialsWithoutBackendUrl(): void
    {
        self::assertNull((new Settings([]))->backendCredentials());
    }

    public function test_baseUrlNeverContainsTheCredentials(): void
    {
        $settings = new Settings(['backend_url' => 'https://lukas:geheim@b.example:8443/pfad']);

        self::assertSame('https://b.example:8443', $settings->backendBaseUrl());
        self::assertStringNotContainsString('lukas', $settings->backendBaseUrl());
        self::assertStringNotContainsString('geheim', $settings->backendBaseUrl());
        self::assertSame('b.example', $settings->backendHost());
    }

    // --- Backend-Adresse: nur Host und Port zaehlen, immer https ---

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function backendUrls(): iterable
    {
        yield 'Pfad wird verworfen' => ['https://b.example/einbettung/v2/', 'https://b.example'];
        yield 'http wird https' => ['http://b.example', 'https://b.example'];
        yield 'Port bleibt' => ['https://b.example:8443', 'https://b.example:8443'];
        yield 'Query und Fragment fallen weg' => ['https://b.example/?x=1#y', 'https://b.example'];
        yield 'Leerzeichen aussen' => ['  https://b.example  ', 'https://b.example'];
        yield 'leer' => ['', ''];
        yield 'ohne Schema kein Host' => ['b.example', ''];
        yield 'Unsinn' => ['https://', ''];
    }

    #[DataProvider('backendUrls')]
    public function test_backendBaseUrl_keepsOnlyHostAndPort(string $input, string $expected): void
    {
        self::assertSame($expected, (new Settings(['backend_url' => $input]))->backendBaseUrl());
    }

    public function test_backendHost_isEmptyWithoutBackendUrl(): void
    {
        self::assertSame('', (new Settings([]))->backendHost());
    }

    // --- Zeitlimit und Cache-Lebensdauer ---

    /**
     * @return iterable<string, array{mixed, float}>
     */
    public static function timeouts(): iterable
    {
        yield 'Vorgabe' => [null, 3.0];
        yield 'leer' => ['', 3.0];
        yield 'Zahl als Text' => ['2.5', 2.5];
        yield 'Zahl' => [5, 5.0];
        yield 'null' => ['0', 3.0];
        yield 'negativ' => ['-1', 3.0];
        yield 'Unsinn' => ['abc', 3.0];
    }

    #[DataProvider('timeouts')]
    public function test_timeout_fallsBackToThreeSeconds(mixed $value, float $expected): void
    {
        self::assertSame($expected, (new Settings(['timeout' => $value]))->timeout());
    }

    /**
     * @return iterable<string, array{mixed, int}>
     */
    public static function cacheLifetimes(): iterable
    {
        yield 'Vorgabe' => [null, 300];
        yield 'leer' => ['', 300];
        yield 'Unsinn' => ['abc', 300];
        yield 'Zahl als Text' => ['60', 60];
        yield 'null heisst kein Frisch-Cache' => ['0', 0];
        yield 'negativ wird null' => ['-5', 0];
    }

    #[DataProvider('cacheLifetimes')]
    public function test_cacheMaxLifetime(mixed $value, int $expected): void
    {
        self::assertSame($expected, (new Settings(['cache_max_lifetime' => $value]))->cacheMaxLifetime());
    }

    // --- Seiten-Einstellungen ---

    public function test_listPagePath_isNormalizedWithoutTrailingSlash(): void
    {
        self::assertSame('/veranstaltungen', (new Settings(['list_page_path' => 'veranstaltungen/']))->listPagePath());
        self::assertSame('/', (new Settings(['list_page_path' => '/']))->listPagePath());
        self::assertNull((new Settings([]))->listPagePath());
        self::assertNull((new Settings(['list_page_path' => '']))->listPagePath());
    }

    public function test_prefixMapping_isNormalized(): void
    {
        $settings = new Settings(['prefix_mapping' => ['prefix' => 'veranstaltungen', 'pageId' => '12']]);

        self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => 12], $settings->prefixMapping());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidPrefixMappings(): iterable
    {
        yield 'fehlt' => [null];
        yield 'kein Array' => ['veranstaltungen'];
        yield 'ohne Seite' => [['prefix' => '/veranstaltungen/']];
        yield 'Seite 0' => [['prefix' => '/veranstaltungen/', 'pageId' => 0]];
        yield 'nur Schraegstrich' => [['prefix' => '/', 'pageId' => 12]];
        yield 'leer' => [['prefix' => '', 'pageId' => 12]];
    }

    #[DataProvider('invalidPrefixMappings')]
    public function test_prefixMapping_isNullWhenIncomplete(mixed $value): void
    {
        self::assertNull((new Settings(['prefix_mapping' => $value]))->prefixMapping());
    }

    public function test_extraPages_keepsOnlyValidEntries(): void
    {
        $settings = new Settings(['extra_pages' => [
            ['pageId' => 7, 'type' => 'list'],
            ['pageId' => '8', 'type' => 'detail'],
            ['pageId' => 9, 'type' => 'teaser'],
            ['pageId' => 0, 'type' => 'list'],
            ['type' => 'list'],
            'unsinn',
            ['pageId' => 7, 'type' => 'detail'],
        ]]);

        self::assertSame([
            ['pageId' => 7, 'type' => 'list'],
            ['pageId' => 8, 'type' => 'detail'],
        ], $settings->extraPages());
    }

    public function test_extraPages_isEmptyWithoutOption(): void
    {
        self::assertSame([], (new Settings([]))->extraPages());
        self::assertSame([], (new Settings(['extra_pages' => 'x']))->extraPages());
    }

    // --- Konstanten in wp-config.php schlagen Optionen ---

    public function test_fromLookups_constantBeatsOptionAndLocksTheField(): void
    {
        $options = ['ausstello_backend_url' => 'https://option.example', 'ausstello_timeout' => '7', 'ausstello_cache_max_lifetime' => '120'];
        $constants = ['AUSSTELLO_BACKEND_URL' => 'https://konstante.example'];

        $settings = Settings::fromLookups(
            static fn (string $name): mixed => $options[$name] ?? null,
            static fn (string $name): mixed => $constants[$name] ?? null,
            static fn (int $pageId): ?string => null,
        );

        self::assertSame('https://konstante.example', $settings->backendBaseUrl());
        self::assertSame(7.0, $settings->timeout());
        self::assertSame(120, $settings->cacheMaxLifetime());
        self::assertTrue($settings->isLocked('backend_url'));
        self::assertFalse($settings->isLocked('timeout'));
        self::assertFalse($settings->isLocked('cache_max_lifetime'));
        self::assertFalse($settings->isLocked('unbekannt'));
    }

    public function test_fromLookups_resolvesListPageIdToPath(): void
    {
        $options = ['ausstello_list_page' => '12'];

        $settings = Settings::fromLookups(
            static fn (string $name): mixed => $options[$name] ?? null,
            static fn (string $name): mixed => null,
            static fn (int $pageId): ?string => $pageId === 12 ? 'veranstaltungen' : null,
        );

        self::assertSame('/veranstaltungen', $settings->listPagePath());
    }

    public function test_fromLookups_unpublishedListPageGivesNoPath(): void
    {
        $settings = Settings::fromLookups(
            static fn (string $name): mixed => $name === 'ausstello_list_page' ? 12 : null,
            static fn (string $name): mixed => null,
            static fn (int $pageId): ?string => null,
        );

        self::assertNull($settings->listPagePath());
    }

    public function test_fromWordPress_readsOptionsAndPublishedListPage(): void
    {
        $options = [
            'ausstello_backend_url' => 'https://b.example',
            'ausstello_list_page' => 12,
            'ausstello_prefix_mapping' => ['prefix' => '/veranstaltungen/', 'pageId' => 13],
            'ausstello_extra_pages' => [['pageId' => 14, 'type' => 'list']],
        ];
        Functions\when('get_option')->alias(static fn (string $name, mixed $default = false): mixed => $options[$name] ?? $default);
        Functions\when('get_post_status')->alias(static fn (int $id): string|false => $id === 12 ? 'publish' : false);
        Functions\when('get_page_uri')->alias(static fn (int $id): string => $id === 12 ? 'veranstaltungen' : '');

        $settings = Settings::fromWordPress();

        self::assertSame('https://b.example', $settings->backendBaseUrl());
        self::assertSame('/veranstaltungen', $settings->listPagePath());
        self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => 13], $settings->prefixMapping());
        self::assertSame([['pageId' => 14, 'type' => 'list']], $settings->extraPages());
        self::assertFalse($settings->isLocked('backend_url'));
    }

    public function test_fromWordPress_frontPageAsListPageHasPathSlash(): void
    {
        $options = ['ausstello_list_page' => 12, 'show_on_front' => 'page', 'page_on_front' => '12'];
        Functions\when('get_option')->alias(static fn (string $name, mixed $default = false): mixed => $options[$name] ?? $default);
        Functions\when('get_post_status')->justReturn('publish');
        Functions\when('get_page_uri')->justReturn('startseite');

        self::assertSame('/', Settings::fromWordPress()->listPagePath());
    }

    public function test_fromWordPress_draftListPageGivesNoPath(): void
    {
        Functions\when('get_option')->alias(static fn (string $name, mixed $default = false): mixed => $name === 'ausstello_list_page' ? 12 : $default);
        Functions\when('get_post_status')->justReturn('draft');
        Functions\expect('get_page_uri')->never();

        self::assertNull(Settings::fromWordPress()->listPagePath());
    }

    /**
     * @return iterable<string, array{mixed, bool}>
     */
    public static function editorStyles(): iterable
    {
        yield 'Vorgabe' => [null, true];
        yield 'leer' => ['', true];
        yield 'an' => ['1', true];
        yield 'true' => [true, true];
        yield 'aus' => ['0', false];
        yield 'false' => [false, false];
        yield 'Text aus' => ['off', false];
    }

    #[DataProvider('editorStyles')]
    public function test_editorStyles(mixed $value, bool $expected): void
    {
        self::assertSame($expected, (new Settings(['editor_styles' => $value]))->editorStyles());
    }
}

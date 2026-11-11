<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Support;

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Client\FetchFailed;
use Werkraum\Ausstello\Client\FetchResult;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Pages\PageScanner;
use Werkraum\Ausstello\Tests\Unit\Client\EnvelopeTest;

/**
 * Gemeinsame Bausteine fuer Ablauf-Tests: Client mit FakeFetcher, Scanner mit dem
 * echten Block-Parser.
 */
final class Fixture
{
    public FakeFetcher $fetcher;
    public ArrayCache $cache;
    public RecordingLog $log;
    public Settings $settings;

    /**
     * @param list<FetchResult|FetchFailed> $answers
     * @param array<string, mixed> $settings
     */
    public function __construct(array $answers, array $settings = [])
    {
        $this->fetcher = new FakeFetcher($answers);
        $this->cache = new ArrayCache();
        $this->log = new RecordingLog();
        $this->settings = new Settings($settings + ['backend_url' => 'https://b.example']);
    }

    public function client(): EnvelopeClient
    {
        return new EnvelopeClient($this->fetcher, $this->cache, $this->log->log(), $this->settings);
    }

    public static function scanner(): PageScanner
    {
        return new PageScanner(
            static fn (string $c): array => (new \WP_Block_Parser())->parse($c),
            static fn (int $id): ?string => null,
            static fn (string $t): array => WpShortcodes::parseAtts($t),
        );
    }

    /**
     * @param array<string, mixed> $override
     */
    public static function ok(array $override = []): FetchResult
    {
        return new FetchResult(200, (string) json_encode(EnvelopeTest::valid($override)));
    }

    /**
     * Pfade der Abrufe ohne Host (/einbettung/v2/...).
     *
     * @return list<string>
     */
    public function requestedPaths(): array
    {
        return array_map(static fn (string $u): string => rawurldecode((string) substr($u, strlen('https://b.example/einbettung/v2/'))), $this->fetcher->requested);
    }
}

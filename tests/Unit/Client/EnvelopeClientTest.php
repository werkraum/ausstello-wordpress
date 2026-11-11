<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Client;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Client\FetchFailed;
use Werkraum\Ausstello\Client\FetchResult;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Tests\Unit\Support\ArrayCache;
use Werkraum\Ausstello\Tests\Unit\Support\FakeFetcher;
use Werkraum\Ausstello\Tests\Unit\Support\RecordingLog;

/**
 * Port von TYPO3 Tests/Unit/Client/EnvelopeClientTest.php (Stand e287f48), dazu
 * die WordPress-Faelle: Zugangsdaten nie in Cache-Schluessel oder Log,
 * exclude_* haelt die Reservekopie nicht ab.
 */
final class EnvelopeClientTest extends TestCase
{
    private ArrayCache $cache;
    private RecordingLog $log;
    private FakeFetcher $fetcher;

    protected function setUp(): void
    {
        $this->cache = new ArrayCache();
        $this->log = new RecordingLog();
    }

    /**
     * @param list<FetchResult|FetchFailed> $answers
     */
    private function client(array $answers, int $cap = 300, string $backendUrl = 'https://b.example/irgendwas/'): EnvelopeClient
    {
        $this->fetcher = new FakeFetcher($answers);

        return new EnvelopeClient(
            $this->fetcher,
            $this->cache,
            $this->log->log(),
            new Settings(['backend_url' => $backendUrl, 'timeout' => '2', 'cache_max_lifetime' => (string) $cap]),
        );
    }

    /**
     * @param array<string, mixed> $override
     */
    private static function ok(array $override = []): FetchResult
    {
        return new FetchResult(200, (string) json_encode(EnvelopeTest::valid($override)));
    }

    // --- portiert aus TYPO3 ---

    public function test_buildsTheUrlFromTheHostOnlyAndKeepsListParameters(): void
    {
        $this->client([self::ok()])->envelope('liste', ['filter' => ['tags' => [1, 2]], 'page' => 2]);

        self::assertSame('https://b.example/einbettung/v2/liste?filter%5Btags%5D%5B0%5D=1&filter%5Btags%5D%5B1%5D=2&page=2', $this->fetcher->requested[0]);
        self::assertSame([2.0], $this->fetcher->timeouts);
    }

    public function test_sendsBasicAuthCredentialsFromTheBackendUrl(): void
    {
        $this->client([self::ok()], 300, 'https://lukas:geh%23eim@b.example')->envelope('liste');

        self::assertSame(['lukas', 'geh#eim'], $this->fetcher->credentials[0]);
    }

    public function test_credentialsNeverEndUpInTheRequestedUrl(): void
    {
        $this->client([self::ok()], 300, 'https://lukas:geheim@b.example')->envelope('liste');

        self::assertSame('https://b.example/einbettung/v2/liste', $this->fetcher->requested[0]);
    }

    public function test_sendsNoCredentialsWithoutUserInTheBackendUrl(): void
    {
        $this->client([self::ok()])->envelope('liste');

        self::assertNull($this->fetcher->credentials[0]);
    }

    public function test_cachesForTheSmallerOfMaxAgeAndCap(): void
    {
        $client = $this->client([self::ok(['cache' => ['maxAge' => 600]])], 120);

        $client->envelope('liste');
        $client->envelope('liste');

        self::assertCount(1, $this->fetcher->requested);
        self::assertContains(120, $this->cache->lifetimes);
    }

    public function test_servesTheStaleCopyWhenTheBackendFails(): void
    {
        $client = $this->client([self::ok(['html' => 'ALT']), new FetchFailed('timeout')], 60);
        $client->envelope('liste');
        $this->cache->dropFresh();

        $envelope = $client->envelope('liste');

        self::assertTrue($envelope->available);
        self::assertSame('ALT', $envelope->html);
    }

    public function test_isUnavailableWithoutStaleCopy(): void
    {
        self::assertFalse($this->client([new FetchFailed('down')])->envelope('liste')->available);
    }

    public function test_serverErrorAndGarbageCountAsUnavailable(): void
    {
        self::assertFalse($this->client([new FetchResult(503, 'Wartung')])->envelope('liste')->available);
        $this->cache->flush();
        self::assertFalse($this->client([new FetchResult(200, '<html>Proxy</html>')])->envelope('liste')->available);
        $this->cache->flush();
        self::assertFalse($this->client([self::ok(['version' => 3])])->envelope('liste')->available);
    }

    public function test_notFoundIsAValidEnvelope(): void
    {
        $envelope = $this->client([new FetchResult(404, (string) json_encode(EnvelopeTest::valid(['status' => 404])))])->envelope('termin/x');

        self::assertTrue($envelope->available);
        self::assertTrue($envelope->isNotFound());
    }

    public function test_notFoundEnvelopeIsCachedFreshButNotStale(): void
    {
        $client = $this->client([new FetchResult(404, (string) json_encode(EnvelopeTest::valid(['status' => 404])))]);
        $client->envelope('termin/x');
        $client->envelope('termin/x');

        self::assertCount(1, $this->fetcher->requested);
        self::assertSame([], $this->cache->keysStartingWith('stale_'));
    }

    public function test_htmlNotFoundBecomesNotFoundEnvelope(): void
    {
        $envelope = $this->client([new FetchResult(404, '<html>Nope</html>')])->envelope('termin/x');

        self::assertTrue($envelope->available);
        self::assertTrue($envelope->isNotFound());
        self::assertSame(60, $envelope->maxAge);
    }

    public function test_json_onlyCachesHttp200(): void
    {
        $client = $this->client([new FetchResult(404, '{"a":1}'), new FetchResult(200, '{"a":1}')]);

        self::assertNull($client->json('optionen'));
        self::assertSame([['__unavailable' => true]], array_values($this->cache->store));
        $this->cache->flush();
        self::assertSame(['a' => 1], $client->json('optionen'));
        self::assertSame([['a' => 1]], array_values($this->cache->store));
    }

    public function test_json_backOffAfterFailure(): void
    {
        $client = $this->client([new FetchFailed('down'), new FetchResult(200, '{"a":1}')]);

        self::assertNull($client->json('sitemap'));
        self::assertNull($client->json('sitemap'));
        self::assertCount(1, $this->fetcher->requested);
        self::assertSame([30], array_values($this->cache->lifetimes));
    }

    public function test_json_neverExceedsTheCap(): void
    {
        $this->client([new FetchResult(200, '{"a":1}')], 30)->json('optionen');

        self::assertSame([30], array_values($this->cache->lifetimes));
    }

    public function test_staleOnlyWithoutVisitorFilterAndOnPageOne(): void
    {
        $client = $this->client([self::ok(), self::ok(), self::ok(), self::ok(), self::ok()]);
        $client->envelope('liste', ['filter' => ['query' => 'a']]);
        $client->envelope('liste', ['page' => '2']);
        $client->envelope('liste', ['page' => 'abc']);
        self::assertSame([], $this->cache->keysStartingWith('stale_'));

        $client->envelope('liste', ['preset' => ['tags' => ['1']]]);
        $client->envelope('liste', ['page' => '1', 'filter' => []]);
        self::assertCount(2, $this->cache->keysStartingWith('stale_'));
    }

    public function test_foreignNotFound_isLogged(): void
    {
        $client = $this->client([new FetchResult(404, '<html>Not Found</html>')], 60, 'https://b.example');

        self::assertTrue($client->envelope('liste')->isNotFound());
        self::assertCount(1, $this->log->withLevel('warning'));
    }

    public function test_json_withCapZeroDoesNotCache(): void
    {
        $client = $this->client([new FetchResult(200, '{"a":1}')], 0);

        self::assertSame(['a' => 1], $client->json('optionen'));
        self::assertSame([], $this->cache->store);
    }

    public function test_backOffAfterFailureWithoutStale(): void
    {
        $client = $this->client([new FetchFailed('down')]);

        self::assertFalse($client->envelope('liste')->available);
        self::assertFalse($client->envelope('liste')->available);
        self::assertCount(1, $this->fetcher->requested);
        self::assertContains(30, $this->cache->lifetimes);
    }

    public function test_backOffAfterFailureWithStale(): void
    {
        $client = $this->client([self::ok(['html' => 'ALT']), new FetchFailed('down')], 60);
        $client->envelope('liste');
        $this->cache->dropFresh();

        $first = $client->envelope('liste');
        $second = $client->envelope('liste');

        self::assertSame('ALT', $first->html);
        self::assertSame('ALT', $second->html);
        self::assertCount(2, $this->fetcher->requested);
        self::assertContains(30, $this->cache->lifetimes);
    }

    public function test_capZeroWritesNoFreshEntry(): void
    {
        $this->client([self::ok()], 0)->envelope('liste');

        self::assertSame([], $this->cache->keysStartingWith('fresh_'));
    }

    // --- neu fuer WordPress ---

    public function test_credentialsNeverEndUpInCacheKeysOrLog(): void
    {
        $client = $this->client([self::ok(), new FetchFailed('down'), new FetchResult(404, 'x')], 300, 'https://lukas:geheim@b.example');
        $client->envelope('liste');
        $client->json('sitemap');
        $client->envelope('termin/x');

        $plainUrl = 'https://b.example/einbettung/v2/liste';
        self::assertContains('fresh_' . sha1($plainUrl), array_keys($this->cache->store));
        self::assertContains('stale_' . sha1($plainUrl), array_keys($this->cache->store));
        self::assertNotEmpty($this->log->lines);
        foreach ([...array_keys($this->cache->store), ...$this->log->lines] as $text) {
            self::assertStringNotContainsString('geheim', $text);
            self::assertStringNotContainsString('lukas', $text);
        }
    }

    public function test_excludePresetKeepsTheStaleCopy(): void
    {
        $client = $this->client([self::ok(), self::ok()]);
        $client->envelope('liste', ['preset' => ['exclude_tags' => ['3']]]);
        $client->envelope('liste', ['preset' => ['tags' => ['1'], 'exclude_locations' => ['2']], 'page' => '1']);

        self::assertCount(2, $this->cache->keysStartingWith('stale_'));
    }

    public function test_withoutBackendUrlNothingIsFetchedAndAnErrorIsLogged(): void
    {
        $client = $this->client([], 300, '');

        self::assertFalse($client->envelope('liste')->available);
        self::assertNull($client->json('optionen'));
        self::assertSame([], $this->fetcher->requested);
        self::assertCount(2, $this->log->withLevel('error'));
    }

    public function test_redirectIsNotFollowedAndCountsAsUnavailable(): void
    {
        $client = $this->client([new FetchResult(301, '')]);

        self::assertFalse($client->envelope('liste')->available);
        self::assertCount(1, $this->log->withLevel('warning'));
    }
}

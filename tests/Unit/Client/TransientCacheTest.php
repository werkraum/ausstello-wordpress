<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Client;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Client\TransientCache;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class TransientCacheTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $transients = [];
    /** @var array<string, int> */
    private array $ttls = [];
    /** @var array<string, mixed> */
    private array $options = [];

    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('get_transient')->alias(fn (string $k): mixed => $this->transients[$k] ?? false);
        Functions\when('set_transient')->alias(function (string $k, mixed $v, int $ttl): bool {
            $this->transients[$k] = $v;
            $this->ttls[$k] = $ttl;

            return true;
        });
        Functions\when('get_option')->alias(fn (string $k, mixed $d = false): mixed => $this->options[$k] ?? $d);
        Functions\when('update_option')->alias(function (string $k, mixed $v): bool {
            $this->options[$k] = $v;

            return true;
        });
    }

    public function test_keyContainsTheGeneration(): void
    {
        (new TransientCache())->set('fresh_' . sha1('x'), ['a' => 1], 60);

        self::assertSame(['ausstello_1_fresh_' . sha1('x')], array_keys($this->transients));
        self::assertSame(60, $this->ttls['ausstello_1_fresh_' . sha1('x')]);
    }

    public function test_keysStayWellBelowTheTransientLimit(): void
    {
        $this->options['ausstello_cache_generation'] = 123456789;
        (new TransientCache())->set('stale_' . sha1('x'), [], 60);

        self::assertLessThan(172, strlen((string) array_key_first($this->transients)));
    }

    public function test_missingEntryIsNull(): void
    {
        self::assertNull((new TransientCache())->get('fresh_nix'));
    }

    public function test_readsWhatWasWritten(): void
    {
        $cache = new TransientCache();
        $cache->set('json_1', ['a' => 1], 30);

        self::assertSame(['a' => 1], $cache->get('json_1'));
    }

    public function test_flushRaisesTheGenerationSoOldEntriesAreGone(): void
    {
        $cache = new TransientCache();
        $cache->set('fresh_1', ['alt' => true], 60);

        $cache->flush();

        self::assertSame(2, $this->options['ausstello_cache_generation']);
        self::assertNull($cache->get('fresh_1'));
        self::assertNull((new TransientCache())->get('fresh_1'));
        $cache->set('fresh_1', ['neu' => true], 60);
        self::assertArrayHasKey('ausstello_2_fresh_1', $this->transients);
    }

    public function test_nonPositiveTtlIsNotStoredBecauseTransientsWouldNeverExpire(): void
    {
        $cache = new TransientCache();
        $cache->set('fresh_1', [], 0);
        $cache->set('fresh_2', [], -5);

        self::assertSame([], $this->transients);
    }

    public function test_brokenGenerationFallsBackToOne(): void
    {
        $this->options['ausstello_cache_generation'] = 'kaputt';
        (new TransientCache())->set('fresh_1', [], 60);

        self::assertArrayHasKey('ausstello_1_fresh_1', $this->transients);
    }
}

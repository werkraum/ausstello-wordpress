<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Client;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use Werkraum\Ausstello\Client\FetchFailed;
use Werkraum\Ausstello\Client\WpHttpFetcher;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class WpHttpFetcherTest extends TestCase
{
    private const URL = 'https://b.example/einbettung/v2/liste';

    /** @var array<string, mixed> */
    private array $args = [];

    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('wp_remote_retrieve_response_code')->alias(static fn (array $r): int => $r['response']['code']);
        Functions\when('wp_remote_retrieve_body')->alias(static fn (array $r): string => $r['body']);
    }

    private function answer(int $code = 200, string $body = '{}'): void
    {
        Functions\expect('wp_remote_get')->once()->andReturnUsing(function (string $url, array $args) use ($code, $body): array {
            self::assertSame(self::URL, $url);
            $this->args = $args;

            return ['response' => ['code' => $code], 'body' => $body];
        });
    }

    public function test_requestsWithExactlyTheseArguments(): void
    {
        $this->answer();

        (new WpHttpFetcher('0.0.0'))->fetch(self::URL, 2.5);

        self::assertSame([
            'timeout' => 2.5,
            'redirection' => 0,
            'sslverify' => true,
            'user-agent' => 'ausstello-wordpress/0.0.0',
            'headers' => ['Accept' => 'application/json'],
        ], $this->args);
    }

    public function test_sendsBasicAuthWhenCredentialsAreGiven(): void
    {
        $this->answer();

        (new WpHttpFetcher('0.0.0'))->fetch(self::URL, 3.0, ['lukas', 'geh#eim']);

        self::assertSame('Basic ' . base64_encode('lukas:geh#eim'), $this->args['headers']['Authorization']);
    }

    public function test_sendsNoAuthWithoutCredentials(): void
    {
        $this->answer();

        (new WpHttpFetcher('0.0.0'))->fetch(self::URL, 3.0);

        self::assertArrayNotHasKey('Authorization', $this->args['headers']);
    }

    public function test_passesStatusAndBodyThrough(): void
    {
        $this->answer(404, '<html>x</html>');

        $result = (new WpHttpFetcher('0.0.0'))->fetch(self::URL, 3.0);

        self::assertSame(404, $result->status);
        self::assertSame('<html>x</html>', $result->body);
    }

    public function test_wpErrorBecomesFetchFailed(): void
    {
        Functions\expect('wp_remote_get')->once()->andReturn(new \WP_Error('http_request_failed', 'cURL error 28: Connection timed out'));

        $this->expectException(FetchFailed::class);
        $this->expectExceptionMessage('cURL error 28');

        (new WpHttpFetcher('0.0.0'))->fetch(self::URL, 3.0);
    }

    public function test_connectTimeoutHookIsAddedOnlyForTheRequestAndRemovedAfterwards(): void
    {
        $this->answer();
        Actions\expectAdded('http_api_curl')->once();
        Actions\expectRemoved('http_api_curl')->once();

        (new WpHttpFetcher('0.0.0'))->fetch(self::URL, 3.0);
    }

    public function test_connectTimeoutHookIsRemovedEvenWhenTheRequestFails(): void
    {
        Functions\expect('wp_remote_get')->once()->andThrow(new \RuntimeException('kaputt'));
        Actions\expectRemoved('http_api_curl')->once();

        $this->expectException(\RuntimeException::class);

        (new WpHttpFetcher('0.0.0'))->fetch(self::URL, 3.0);
    }

    public function test_connectTimeoutIsTheSmallerOfTwoSecondsAndTheTimeout(): void
    {
        self::assertSame(2000, WpHttpFetcher::connectTimeoutMs(3.0));
        self::assertSame(1500, WpHttpFetcher::connectTimeoutMs(1.5));
        self::assertSame(2000, WpHttpFetcher::connectTimeoutMs(2.0));
    }
}

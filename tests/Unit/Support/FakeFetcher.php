<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Support;

use Werkraum\Ausstello\Client\FetchFailed;
use Werkraum\Ausstello\Client\FetchResult;
use Werkraum\Ausstello\Client\HttpFetcher;

/**
 * Liefert vorgegebene Antworten der Reihe nach und merkt sich die Abrufe.
 */
final class FakeFetcher implements HttpFetcher
{
    /** @var list<string> */
    public array $requested = [];
    /** @var list<array{0: string, 1: string}|null> */
    public array $credentials = [];
    /** @var list<float> */
    public array $timeouts = [];

    /**
     * @param list<FetchResult|FetchFailed> $answers
     */
    public function __construct(private array $answers)
    {
    }

    public function fetch(string $url, float $timeout, ?array $basicAuth = null): FetchResult
    {
        $this->requested[] = $url;
        $this->credentials[] = $basicAuth;
        $this->timeouts[] = $timeout;
        $answer = array_shift($this->answers) ?? throw new \LogicException('Keine Antwort mehr fuer ' . $url);
        if ($answer instanceof FetchFailed) {
            throw $answer;
        }

        return $answer;
    }
}

<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Client;

final readonly class FetchResult
{
    public function __construct(public int $status, public string $body)
    {
    }
}

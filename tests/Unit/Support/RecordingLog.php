<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Support;

use Werkraum\Ausstello\Client\Log;

/**
 * Log, das die fertigen Zeilen sammelt statt sie zu schreiben.
 */
final class RecordingLog
{
    /** @var list<string> */
    public array $lines = [];

    public function log(): Log
    {
        return new Log(function (string $line): void {
            $this->lines[] = $line;
        });
    }

    /**
     * @return list<string>
     */
    public function withLevel(string $level): array
    {
        return array_values(array_filter($this->lines, static fn (string $l): bool => str_starts_with($l, 'ausstello: [' . $level . ']')));
    }
}

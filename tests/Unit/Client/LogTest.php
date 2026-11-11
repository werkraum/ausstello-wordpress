<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Client;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Tests\Unit\Support\RecordingLog;

final class LogTest extends TestCase
{
    public function test_writesPrefixLevelMessageAndContextAsJson(): void
    {
        $recording = new RecordingLog();
        $log = $recording->log();

        $log->warning('Backend nicht erreichbar', ['url' => 'https://b.example/einbettung/v2/liste?filter%5Bquery%5D=ä']);
        $log->error('backendUrl fehlt');

        self::assertSame([
            'ausstello: [warning] Backend nicht erreichbar {"url":"https://b.example/einbettung/v2/liste?filter%5Bquery%5D=ä"}',
            'ausstello: [error] backendUrl fehlt',
        ], $recording->lines);
    }
}

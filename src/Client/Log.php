<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Client;

/**
 * Schreibt Warnungen und Fehler mit Praefix "ausstello:" ins PHP-Fehlerprotokoll
 * (bei WP_DEBUG_LOG in wp-content/debug.log). Adressen im Kontext stammen immer
 * aus Settings::backendBaseUrl() und enthalten nie Zugangsdaten.
 */
final class Log
{
    /** @var \Closure(string): void */
    private \Closure $writer;

    /**
     * @param (\Closure(string): void)|null $writer nur fuer Tests; sonst error_log
     */
    public function __construct(?\Closure $writer = null)
    {
        $this->writer = $writer ?? static function (string $line): void {
            error_log($line);
        };
    }

    /**
     * @param array<string, mixed> $context
     */
    public function warning(string $message, array $context = []): void
    {
        $this->write('warning', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function error(string $message, array $context = []): void
    {
        $this->write('error', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function write(string $level, string $message, array $context): void
    {
        $line = 'ausstello: [' . $level . '] ' . $message;
        if ($context !== []) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        }
        ($this->writer)($line);
    }
}

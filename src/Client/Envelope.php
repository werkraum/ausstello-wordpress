<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Client;

/**
 * Die Antwort des Backends nach Vertrag Version 2 (Spec Abschnitt 1).
 */
final readonly class Envelope
{
    public const VERSION = 2;

    /**
     * @param array<string, mixed> $head
     * @param array<string, mixed> $assets
     */
    public function __construct(
        public bool $available,
        public int $status,
        public string $html,
        public array $head,
        public array $assets,
        public int $maxAge,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        if (($data['version'] ?? null) !== self::VERSION
            || !is_int($data['status'] ?? null)
            || !is_string($data['html'] ?? null)
            || !is_array($data['head'] ?? null)
            || !is_array($data['assets'] ?? null)) {
            return null;
        }
        $cache = is_array($data['cache'] ?? null) ? $data['cache'] : [];

        return new self(true, $data['status'], $data['html'], $data['head'], $data['assets'], (int) ($cache['maxAge'] ?? 60));
    }

    public static function unavailable(): self
    {
        return new self(false, 503, '', [], [], 0);
    }

    public static function notFound(): self
    {
        return new self(true, 404, '', [], [], 60);
    }

    public function isNotFound(): bool
    {
        return $this->status === 404;
    }
}

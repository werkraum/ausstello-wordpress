<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Support;

use Werkraum\Ausstello\Client\Cache;

/**
 * Cache im Speicher; merkt sich die Lebensdauer je Schluessel fuer Pruefungen.
 */
final class ArrayCache implements Cache
{
    /** @var array<string, mixed> */
    public array $store = [];
    /** @var array<string, int> */
    public array $lifetimes = [];

    public function get(string $key): mixed
    {
        return $this->store[$key] ?? null;
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        // Wie TransientCache: ohne positive Lebensdauer wird nichts gespeichert.
        if ($ttl <= 0) {
            return;
        }
        $this->store[$key] = $value;
        $this->lifetimes[$key] = $ttl;
    }

    public function flush(): void
    {
        $this->store = [];
        $this->lifetimes = [];
    }

    /**
     * @return list<string>
     */
    public function keysStartingWith(string $prefix): array
    {
        return array_values(array_filter(array_keys($this->store), static fn (string $k): bool => str_starts_with($k, $prefix)));
    }

    public function dropFresh(): void
    {
        foreach ($this->keysStartingWith('fresh_') as $key) {
            unset($this->store[$key]);
        }
    }
}

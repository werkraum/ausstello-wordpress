<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Client;

/**
 * Cache ueber Transients (mit Objekt-Cache dort, sonst in der Datenbank).
 * Leeren ohne Aufzaehlen: Eine Generationsnummer steckt im Schluessel, flush()
 * erhoeht sie; alte Eintraege laufen von selbst ab.
 */
final class TransientCache implements Cache
{
    public const GENERATION_OPTION = 'ausstello_cache_generation';

    private ?int $generation = null;

    public function get(string $key): mixed
    {
        $value = get_transient($this->name($key));

        return $value === false ? null : $value;
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        // Transients mit Lebensdauer 0 laufen nie ab - dann lieber gar nicht speichern.
        if ($ttl <= 0) {
            return;
        }
        set_transient($this->name($key), $value, $ttl);
    }

    public function flush(): void
    {
        $this->generation = $this->generation() + 1;
        update_option(self::GENERATION_OPTION, $this->generation, true);
    }

    private function name(string $key): string
    {
        return 'ausstello_' . $this->generation() . '_' . $key;
    }

    private function generation(): int
    {
        if ($this->generation === null) {
            $value = get_option(self::GENERATION_OPTION, 1);
            $this->generation = is_numeric($value) && (int) $value > 0 ? (int) $value : 1;
        }

        return $this->generation;
    }
}

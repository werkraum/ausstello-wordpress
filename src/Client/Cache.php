<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Client;

interface Cache
{
    /**
     * @return mixed null, wenn nichts (mehr) gespeichert ist
     */
    public function get(string $key): mixed;

    /**
     * @param int $ttl Lebensdauer in Sekunden; <= 0 speichert nichts
     */
    public function set(string $key, mixed $value, int $ttl): void;

    /**
     * Macht alle Eintraege ungueltig („Cache leeren“).
     */
    public function flush(): void;
}

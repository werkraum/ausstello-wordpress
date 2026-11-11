<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

/**
 * Verlauf des Shortcode-Generators, gemeinsam fuer alle Redakteure (Spec Abschnitt 7):
 * neuester oben; derselbe Shortcode ein zweites Mal wandert nach oben statt doppelt;
 * unbenannte rotieren nach den letzten 30 heraus, benannte (Favoriten) bleiben, bis
 * jemand sie loescht.
 *
 * @phpstan-type Entry array{id: string, shortcode: string, name: string, userId: int, created: int}
 */
final class ShortcodeHistory
{
    public const OPTION = 'ausstello_shortcode_history';
    public const MAX_UNNAMED = 30;
    private const MAX_NAME = 80;

    /**
     * @param list<Entry> $entries
     */
    public function __construct(private array $entries = [])
    {
    }

    public static function fromArray(mixed $data): self
    {
        $entries = [];
        foreach (is_array($data) ? $data : [] as $entry) {
            if (
                is_array($entry)
                && is_string($entry['id'] ?? null)
                && is_string($entry['shortcode'] ?? null)
                && is_string($entry['name'] ?? null)
                && is_int($entry['userId'] ?? null)
                && is_int($entry['created'] ?? null)
            ) {
                $entries[] = [
                    'id' => $entry['id'],
                    'shortcode' => $entry['shortcode'],
                    'name' => $entry['name'],
                    'userId' => $entry['userId'],
                    'created' => $entry['created'],
                ];
            }
        }

        return new self($entries);
    }

    /**
     * @return list<Entry>
     */
    public function entries(): array
    {
        return $this->entries;
    }

    /**
     * @return list<Entry>
     */
    public function toArray(): array
    {
        return $this->entries;
    }

    public static function idFor(string $shortcode): string
    {
        return substr(sha1($shortcode), 0, 12);
    }

    public function add(string $shortcode, int $userId, int $now): void
    {
        $id = self::idFor($shortcode);
        $name = '';
        foreach ($this->entries as $index => $entry) {
            if ($entry['id'] === $id) {
                $name = $entry['name'];
                unset($this->entries[$index]);
            }
        }
        array_unshift($this->entries, ['id' => $id, 'shortcode' => $shortcode, 'name' => $name, 'userId' => $userId, 'created' => $now]);

        $unnamed = 0;
        $this->entries = array_values(array_filter(
            $this->entries,
            static function (array $entry) use (&$unnamed): bool {
                return $entry['name'] !== '' || ++$unnamed <= self::MAX_UNNAMED;
            },
        ));
    }

    public function rename(string $id, string $name): bool
    {
        $name = mb_substr(trim(strip_tags($name)), 0, self::MAX_NAME);
        foreach ($this->entries as $index => $entry) {
            if ($entry['id'] === $id) {
                $this->entries[$index]['name'] = $name;

                return true;
            }
        }

        return false;
    }

    public function delete(string $id): bool
    {
        $before = count($this->entries);
        $this->entries = array_values(array_filter($this->entries, static fn (array $entry): bool => $entry['id'] !== $id));

        return count($this->entries) !== $before;
    }
}

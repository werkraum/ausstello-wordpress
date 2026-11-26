<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Pages;

use Werkraum\Ausstello\Config\Settings;

/**
 * Welche veroeffentlichten Seiten ausstello-Elemente haben (gefunden oder unter
 * "Weitere ausstello-Seiten" eingetragen), mit Pfad und Arten. Gespeichert in der
 * Option ausstello_pages; neu aufgebaut beim Speichern (RegistryHooks).
 */
final class PageRegistry
{
    public const OPTION = 'ausstello_pages';

    /** @var array<string, int> normalisierter Pfad => Seiten-Id */
    private array $byPath = [];

    /**
     * @param array<int, array{path: string, list: bool, teaser: bool, detail: bool}> $pages
     */
    private function __construct(private readonly array $pages)
    {
        foreach ($pages as $id => $page) {
            $this->byPath[self::normalize($page['path'])] = $id;
        }
    }

    public static function build(PageSource $source, PageScanner $scanner, Settings $settings): self
    {
        $pages = [];
        foreach ($source->candidatePages() as $candidate) {
            $types = [];
            foreach ($scanner->scan($candidate['content']) as $element) {
                $types[$element->type] = true;
            }
            if ($types !== []) {
                $pages[$candidate['id']] = self::entry($source->path($candidate['id']), $types);
            }
        }
        foreach ($settings->extraPages() as $extra) {
            if ($source->publishedPage($extra['pageId']) === null) {
                continue;
            }
            $existing = $pages[$extra['pageId']] ?? self::entry($source->path($extra['pageId']), []);
            $existing[$extra['type']] = true;
            $pages[$extra['pageId']] = $existing;
        }
        ksort($pages);

        return new self($pages);
    }

    public static function fromOption(): self
    {
        return self::fromArray(get_option(self::OPTION, []));
    }

    public static function fromArray(mixed $data): self
    {
        $pages = [];
        foreach (is_array($data) ? $data : [] as $id => $page) {
            if (!is_int($id) || $id <= 0 || !is_array($page) || !is_string($page['path'] ?? null)) {
                continue;
            }
            $pages[$id] = [
                'path' => $page['path'],
                'list' => ($page['list'] ?? false) === true,
                'teaser' => ($page['teaser'] ?? false) === true,
                'detail' => ($page['detail'] ?? false) === true,
            ];
        }

        return new self($pages);
    }

    /**
     * @return array<int, array{path: string, list: bool, teaser: bool, detail: bool}>
     */
    public function toArray(): array
    {
        return $this->pages;
    }

    public function pageByPath(string $path): ?int
    {
        return $this->byPath[self::normalize($path)] ?? null;
    }

    public function isAusstelloPath(string $path): bool
    {
        return $this->pageByPath($path) !== null;
    }

    /**
     * @return array{path: string, list: bool, teaser: bool, detail: bool}|null
     */
    public function page(int $id): ?array
    {
        return $this->pages[$id] ?? null;
    }

    /**
     * @return array<int, string> Seiten-Id => Pfad
     */
    public function detailPages(): array
    {
        $detail = [];
        foreach ($this->pages as $id => $page) {
            if ($page['detail']) {
                $detail[$id] = $page['path'];
            }
        }

        return $detail;
    }

    /**
     * Seiten mit einer Liste (Ziel des „zurück“-Links).
     *
     * @return array<int, string> Seiten-Id => Pfad
     */
    public function listPages(): array
    {
        $list = [];
        foreach ($this->pages as $id => $page) {
            if ($page['list']) {
                $list[$id] = $page['path'];
            }
        }

        return $list;
    }

    /**
     * Detailseiten ohne Liste oder Teaser: ohne Termin ein 404 (Prefetch), also
     * nicht in die Sitemaps von WordPress, Yoast und Rank Math.
     *
     * @return list<int>
     */
    public function detailOnlyPages(): array
    {
        $ids = [];
        foreach ($this->pages as $id => $page) {
            if ($page['detail'] && !$page['list'] && !$page['teaser']) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Aendert sich nur, wenn sich die Rewrite-Regeln aendern muessen (Detailseiten, ihre Pfade).
     */
    public function hash(): string
    {
        return sha1((string) json_encode($this->detailPages()));
    }

    /**
     * Vergleichsform: dekodiert, Kleinbuchstaben, ein fuehrender und kein abschliessender Schraegstrich.
     */
    public static function normalize(string $path): string
    {
        return '/' . trim(strtolower(rawurldecode($path)), '/');
    }

    /**
     * @param array<string, true> $types
     * @return array{path: string, list: bool, teaser: bool, detail: bool}
     */
    private static function entry(string $path, array $types): array
    {
        return [
            'path' => $path,
            'list' => isset($types['list']),
            'teaser' => isset($types['teaser']),
            'detail' => isset($types['detail']),
        ];
    }
}

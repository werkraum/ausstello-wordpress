<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Support;

use Werkraum\Ausstello\Client\Envelope;
use Werkraum\Ausstello\Request\PageState;
use Werkraum\Ausstello\Request\RequestContext;

/**
 * Kopf-Daten wie vom Backend: Detail eines Termins und gefilterte Liste, fuer die
 * Adapter-Tests (Kern, Yoast, Rank Math).
 */
final class HeadFixture
{
    public const CANONICAL = 'https://site.example/veranstaltungen/Rosenfuehrung-1';
    public const IMAGE = 'https://b.example/files/og/rosen.jpg';
    public const IMAGE_2 = 'https://b.example/files/og/rosen-2.jpg';

    /**
     * @return array<string, mixed>
     */
    public static function detailHead(): array
    {
        return [
            'title' => 'Rosenfuehrung',
            'titleSuffix' => null,
            'description' => 'Fuehrung durch den Rosengarten',
            'canonical' => self::CANONICAL,
            'robots' => 'index,follow',
            'meta' => [
                ['property' => 'og:type', 'content' => 'website'],
                ['property' => 'og:title', 'content' => 'Rosenfuehrung'],
                ['property' => 'og:description', 'content' => 'Fuehrung durch den Rosengarten'],
                ['property' => 'og:url', 'content' => self::CANONICAL],
                ['property' => 'og:image', 'content' => self::IMAGE],
                ['property' => 'og:image:width', 'content' => '1200'],
                ['property' => 'og:image:height', 'content' => '630'],
                ['property' => 'og:image:alt', 'content' => 'Rosen im Juni'],
                ['name' => 'twitter:card', 'content' => 'summary_large_image'],
                ['property' => 'og:image', 'content' => self::IMAGE_2],
            ],
            'links' => [],
            'jsonLd' => [['@context' => 'https://schema.org', '@type' => 'Event', 'name' => 'Rosenfuehrung']],
        ];
    }

    /**
     * Gefilterte Liste: noindex,follow, Canonical der ungefilterten Liste.
     *
     * @return array<string, mixed>
     */
    public static function filteredListHead(): array
    {
        return [
            'title' => null,
            'titleSuffix' => null,
            'description' => null,
            'canonical' => 'https://site.example/veranstaltungen',
            'robots' => 'noindex,follow',
            'meta' => [],
            'links' => [],
            'jsonLd' => [],
        ];
    }

    /**
     * @param array<string, mixed> $head
     * @param array<string, mixed> $get
     */
    public static function state(array $head, string $pageTitle = 'Termin', array $get = []): PageState
    {
        $state = new PageState();
        $state->pageTitle = $pageTitle;
        $state->context = new RequestContext('/veranstaltungen', $get);
        $state->head->apply(new Envelope(true, 200, '', $head, [], 60), $pageTitle);

        return $state;
    }

    /**
     * Seite ohne ausstello-Element.
     */
    public static function emptyState(): PageState
    {
        $state = new PageState();
        $state->pageTitle = 'Impressum';

        return $state;
    }
}

<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Head;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Client\Envelope;
use Werkraum\Ausstello\Head\HeadRules;

/**
 * Port von TYPO3 Tests/Unit/Seo/EnvelopeApplierTest.php und
 * Tests/Unit/EventListener/ApplyCanonicalTest.php (Stand e287f48) - hier gegen
 * das Ergebnis (HeadState) statt gegen TYPO3-Dienste.
 */
final class HeadRulesTest extends TestCase
{
    private HeadRules $rules;

    protected function setUp(): void
    {
        $this->rules = new HeadRules();
    }

    /**
     * @param array<string, mixed> $head
     * @param array<string, mixed> $assets
     */
    private static function envelope(array $head, array $assets = []): Envelope
    {
        return new Envelope(true, 200, '', $head, $assets, 60);
    }

    // --- Titel ---

    public function test_titleOnly(): void
    {
        $this->rules->apply(self::envelope(['title' => 'Rosen']), 'Veranstaltungen');
        self::assertSame('Rosen', $this->rules->state()->title);
    }

    public function test_titleAndSuffix(): void
    {
        $this->rules->apply(self::envelope(['title' => 'Rosen', 'titleSuffix' => 'Seite 2']), 'Veranstaltungen');
        self::assertSame('Rosen – Seite 2', $this->rules->state()->title);
    }

    public function test_suffixOnlyUsesPageTitle(): void
    {
        $this->rules->apply(self::envelope(['title' => null, 'titleSuffix' => 'Seite 2']), 'Veranstaltungen');
        self::assertSame('Veranstaltungen – Seite 2', $this->rules->state()->title);
    }

    public function test_suffixOnlyWithEmptyPageTitleLeavesTitleUntouched(): void
    {
        $this->rules->apply(self::envelope(['title' => null, 'titleSuffix' => 'Seite 2']), '');
        self::assertNull($this->rules->state()->title);
    }

    public function test_noTitleData_leavesTitleUntouched(): void
    {
        $this->rules->apply(self::envelope(['title' => null, 'titleSuffix' => null]), 'Veranstaltungen');
        self::assertNull($this->rules->state()->title);
    }

    public function test_teaserAfterDetail_keepsTheDetailTitle(): void
    {
        $this->rules->apply(self::envelope(['title' => 'Rosenschnitt']), 'Termin');
        $this->rules->apply(self::envelope(['title' => null]), 'Termin');

        self::assertSame('Rosenschnitt', $this->rules->state()->title);
    }

    // --- Meta ---

    public function test_repeatedMetaKeysAreKeptFirstReplacesOthersAppend(): void
    {
        $this->rules->apply(self::envelope(['description' => 'D', 'meta' => [
            ['property' => 'og:image', 'content' => 'a.png'],
            ['property' => 'og:image', 'content' => 'b.png'],
            ['name' => 'twitter:card', 'content' => 'summary'],
        ]]), '');

        self::assertSame(['description' => ['D'], 'og:image' => ['a.png', 'b.png'], 'twitter:card' => ['summary']], $this->rules->state()->meta);
    }

    public function test_laterEnvelopeReplacesTheFirstValueOfAKey(): void
    {
        $this->rules->apply(self::envelope(['meta' => [['property' => 'og:title', 'content' => 'Liste'], ['property' => 'og:image', 'content' => 'a.png']]]), '');
        $this->rules->apply(self::envelope(['meta' => [['property' => 'og:title', 'content' => 'Termin']]]), '');

        self::assertSame(['og:title' => ['Termin'], 'og:image' => ['a.png']], $this->rules->state()->meta);
    }

    public function test_metaWithoutKeyIsDropped(): void
    {
        $this->rules->apply(self::envelope(['meta' => [['content' => 'x'], 'kaputt', ['property' => '', 'content' => 'y']]]), '');

        self::assertSame([], $this->rules->state()->meta);
    }

    // --- Robots ---

    public function test_robotsIndexFollow_leavesThePageValue(): void
    {
        $this->rules->apply(self::envelope(['robots' => 'index,follow', 'description' => 'D']), '');

        self::assertNull($this->rules->state()->robots);
        self::assertSame(['description' => ['D']], $this->rules->state()->meta);
    }

    public function test_robotsNoindex_replacesThePageValue(): void
    {
        $this->rules->apply(self::envelope(['robots' => 'noindex,follow']), '');
        self::assertSame('noindex,follow', $this->rules->state()->robots);

        $this->rules->apply(self::envelope(['robots' => 'index,nofollow']), '');
        self::assertSame('index,nofollow', $this->rules->state()->robots);
    }

    public function test_laterIndexFollowDoesNotLiftANoindex(): void
    {
        $this->rules->apply(self::envelope(['robots' => 'noindex,follow']), '');
        $this->rules->apply(self::envelope(['robots' => 'index,follow']), '');

        self::assertSame('noindex,follow', $this->rules->state()->robots);
    }

    // --- Links, JSON-LD ---

    public function test_linksAndJsonLdOnlyFromTheFirstEnvelopeThatHasThem(): void
    {
        $this->rules->apply(self::envelope([]), '');
        $this->rules->apply(self::envelope(['links' => [['rel' => 'next', 'href' => 'https://k.example/l?page=2']], 'jsonLd' => [['@type' => 'Event']]]), '');
        $this->rules->apply(self::envelope(['links' => [['rel' => 'prev', 'href' => 'https://k.example/l']], 'jsonLd' => [['@type' => 'Place']]]), '');

        self::assertSame([['rel' => 'next', 'href' => 'https://k.example/l?page=2']], $this->rules->state()->links);
        self::assertSame([['@type' => 'Event']], $this->rules->state()->jsonLd);
    }

    // --- Assets ---

    public function test_assetIdentifiersDependOnContentAndDuplicatesFallAway(): void
    {
        $this->rules->apply(self::envelope([], ['css' => ['https://b/a.css'], 'js' => [['src' => 'https://b/a.js', 'type' => 'module']], 'inlineCss' => '.a{}']), '');
        $this->rules->apply(self::envelope([], ['css' => ['https://b/a.css', 'https://b/c.css'], 'js' => ['https://b/a.js', ['src' => 'https://b/d.js']], 'inlineCss' => '.b{}']), '');

        $state = $this->rules->state();
        self::assertSame([
            'ausstello-css-' . md5('https://b/a.css') => 'https://b/a.css',
            'ausstello-css-' . md5('https://b/c.css') => 'https://b/c.css',
        ], $state->css);
        self::assertSame([
            'ausstello-js-' . md5('https://b/a.js') => 'https://b/a.js',
            'ausstello-js-' . md5('https://b/d.js') => 'https://b/d.js',
        ], $state->js);
        self::assertSame('.a{}', $state->inlineCss);
    }

    public function test_emptyAssetEntriesAreIgnored(): void
    {
        $this->rules->apply(self::envelope([], ['css' => ['', 5], 'js' => [['src' => ''], null], 'inlineCss' => '']), '');

        self::assertSame([], $this->rules->state()->css);
        self::assertSame([], $this->rules->state()->js);
        self::assertNull($this->rules->state()->inlineCss);
    }

    // --- Canonical ---

    public function test_teaserAfterDetail_keepsTheDetailCanonical(): void
    {
        $this->rules->apply(self::envelope(['canonical' => 'https://k.example/detail/x']), '');
        $this->rules->apply(self::envelope(['canonical' => null]), '');
        $this->rules->apply(self::envelope([]), '');

        self::assertSame('https://k.example/detail/x', $this->rules->state()->canonical);
    }

    public function test_teaserBeforeDetail_detailCanonicalWins(): void
    {
        $this->rules->apply(self::envelope([]), '');
        $this->rules->apply(self::envelope(['canonical' => 'https://k.example/detail/x']), '');

        self::assertSame('https://k.example/detail/x', $this->rules->state()->canonical);
    }

    public function test_canonicalFor_appendsPageToThePageCanonical(): void
    {
        self::assertSame('https://t.example/veranstaltungen?page=2', $this->rules->state()->canonicalFor('https://t.example/veranstaltungen', ['page' => '2']));
    }

    public function test_canonicalFor_filteredPagePointsAtTheUnfilteredBase(): void
    {
        self::assertSame('https://t.example/veranstaltungen', $this->rules->state()->canonicalFor('https://t.example/veranstaltungen', ['page' => '2', 'filter' => ['query' => 'a']]));
    }

    public function test_canonicalFor_emptyFilterStillAppendsPage(): void
    {
        self::assertSame('https://t.example/veranstaltungen?page=3', $this->rules->state()->canonicalFor('https://t.example/veranstaltungen', ['page' => '3', 'filter' => []]));
    }

    public function test_canonicalFor_emptyPageCanonicalStaysEmpty(): void
    {
        self::assertSame('', $this->rules->state()->canonicalFor('', ['page' => '2']));
    }

    public function test_canonicalFor_backendCanonicalWins(): void
    {
        $this->rules->apply(self::envelope(['canonical' => 'https://kunde.example/detail/x']), '');

        self::assertSame('https://kunde.example/detail/x', $this->rules->state()->canonicalFor('https://t.example/veranstaltungen/detail/x', ['page' => '2']));
    }

    public function test_canonicalFor_disabledPageCanonicalIsRespected(): void
    {
        $this->rules->apply(self::envelope(['canonical' => 'https://kunde.example/detail/x']), '');

        self::assertNull($this->rules->state()->canonicalFor(null, ['page' => '2']));
    }

    public function test_emptyState(): void
    {
        $state = (new HeadRules())->state();

        self::assertFalse($state->rendered);
        self::assertNull($state->title);
        self::assertNull($state->canonical);
        self::assertSame([], $state->meta);
    }
}

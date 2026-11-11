<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

use Werkraum\Ausstello\Request\PageState;

/**
 * Kopf mit Yoast SEO. Die Werte gehen ueber den Filter wpseo_frontend_presentation
 * in Yoasts Presentation, bevor Yoast sie erzeugt: so verwenden Meta-Tags und
 * Yoasts eigener Schema-Graph (WebPage, Breadcrumb) denselben Titel und Canonical -
 * mit den Einzelfiltern (wpseo_title, wpseo_canonical) zeigte der Graph weiter auf
 * die Detail-Seite ohne Termin, also einen 404.
 *
 * Yoasts wp_robots-Anbindung holt die Presentation ohne diesen Filter; deshalb
 * setzt auch wpseo_robots_array die Werte - wer zuerst kommt, je Presentation einmal.
 * Der Permalink folgt dem Canonical, weil Yoast daraus die @id seines Graphen baut.
 *
 * Was Yoast nicht ausgibt (og:image:alt, Links, unser JSON-LD neben Yoasts Graph),
 * kommt danach in wp_head. Robots nur verschaerfen; nie false zurueckgeben (Yoast
 * macht daraus noindex,nofollow). Den Canonical laesst Yoast auf noindex-Seiten
 * selbst weg (Spike Abschnitt 5).
 */
final class YoastHead
{
    /** Meta-Schluessel => Eigenschaft der Presentation */
    private const PROPERTIES = [
        'description' => 'meta_description',
        'og:type' => 'open_graph_type',
        'og:title' => 'open_graph_title',
        'og:description' => 'open_graph_description',
        'og:url' => 'open_graph_url',
        'twitter:card' => 'twitter_card',
        'twitter:title' => 'twitter_title',
        'twitter:description' => 'twitter_description',
        'twitter:image' => 'twitter_image',
    ];

    /** Bildwerte, die Yoast aus open_graph_images ausgibt (alt nicht) */
    private const IMAGE_KEYS = ['og:image', 'og:image:width', 'og:image:height'];

    private \Closure $responsible;

    /** @var array<int, true> spl_object_id der schon gesetzten Presentations */
    private array $applied = [];

    /** @var list<string> Meta-Schluessel, die Yoast mit unserem Wert ausgibt */
    private array $handled = [];

    public function __construct(
        private readonly PageState $state,
        ?\Closure $responsible = null,
        private readonly HeadPrinter $printer = new HeadPrinter(),
    ) {
        $this->responsible = $responsible ?? static fn (): bool => HeadOutput::adapter() === HeadOutput::YOAST;
    }

    public function register(): void
    {
        add_filter('wpseo_frontend_presentation', [$this, 'presentation']);
        add_filter('wpseo_robots_array', [$this, 'robotsArray'], 10, 2);
        // nach Yoasts Kopf (wp_head, Prioritaet 1)
        add_action('wp_head', [$this, 'printHead'], 99);
    }

    public function presentation(mixed $presentation): mixed
    {
        $state = $this->active();
        if ($state === null || !is_object($presentation) || isset($this->applied[spl_object_id($presentation)])) {
            return $presentation;
        }
        $this->applied[spl_object_id($presentation)] = true;

        if ($state->title !== null) {
            $presentation->title = self::title(self::string($presentation->title), $this->state->pageTitle, $state->title);
        }

        $robots = $presentation->robots;
        if (is_array($robots)) {
            if ($state->noindex()) {
                $robots['index'] = 'noindex';
            }
            if ($state->nofollow()) {
                $robots['follow'] = 'nofollow';
            }
            $presentation->robots = $robots;
        }

        $canonical = $state->canonicalFor(self::string($presentation->canonical), $this->state->context->get ?? []);
        if ($canonical !== null && $canonical !== '') {
            $presentation->canonical = $canonical;
            $presentation->permalink = $canonical;
        }

        foreach (self::PROPERTIES as $key => $property) {
            $value = $state->first($key);
            if ($value !== null) {
                $presentation->{$property} = $value;
                $this->handled[] = $key;
            }
        }

        $images = $this->images($state);
        if ($images !== []) {
            $presentation->open_graph_images = $images;
            array_push($this->handled, ...self::IMAGE_KEYS);
        }

        return $presentation;
    }

    /**
     * Robots fuer Yoasts Ausgabe (auch ueber wp_robots); setzt dabei die Presentation.
     *
     * @return mixed das Robots-Array, verschaerft
     */
    public function robotsArray(mixed $robots, mixed $presentation = null): mixed
    {
        $this->presentation($presentation);
        $state = $this->active();
        if ($state === null || !is_array($robots)) {
            return $robots;
        }
        if ($state->noindex()) {
            $robots['index'] = 'noindex';
        }
        if ($state->nofollow()) {
            $robots['follow'] = 'nofollow';
        }

        return $robots;
    }

    public function printHead(): void
    {
        $state = $this->active();
        if ($state !== null) {
            echo $this->printer->html($state, $this->handled); // phpcs:ignore WordPress.Security.EscapeOutput -- HeadPrinter escaped
        }
    }

    /**
     * Bilder im Format von Yoast (Adresse => Werte); Breite und Hoehe gehoeren zum ersten.
     *
     * @return array<string, array<string, int|string>>
     */
    private function images(HeadState $state): array
    {
        $images = [];
        foreach ($state->meta['og:image'] ?? [] as $url) {
            $images[$url] = ['url' => $url];
        }
        $first = array_key_first($images);
        if ($first !== null) {
            foreach (['width', 'height'] as $size) {
                $value = $state->first('og:image:' . $size);
                if ($value !== null && ctype_digit($value)) {
                    $images[$first][$size] = (int) $value;
                }
            }
        }

        return $images;
    }

    /**
     * Yoast ersetzt die Variablen erst bei der Ausgabe: steht noch die Vorlage da,
     * kommt unser Titel an die Stelle von %%title%%.
     */
    private static function title(string $seoTitle, string $pageTitle, string $title): string
    {
        if (str_contains($seoTitle, '%%title%%')) {
            return str_replace('%%title%%', str_replace('%%', '%', $title), $seoTitle);
        }

        return SeoTitle::merge($seoTitle, $pageTitle, $title);
    }

    private function active(): ?HeadState
    {
        return HeadOutput::active($this->state, ($this->responsible)());
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}

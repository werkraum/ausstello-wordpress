<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

use Werkraum\Ausstello\Request\PageState;

/**
 * Kopf mit Rank Math (Filternamen laut Spike Abschnitt 5). Titel, Description,
 * Robots und Canonical ueber die Filter von Rank Maths "Paper" - daraus baut Rank
 * Math auch seinen Schema-Graph, der damit zum Termin passt.
 *
 * Open Graph und Twitter: Rank Math schickt jeden Tag vor der Ausgabe durch
 * rank_math/opengraph/{facebook|twitter}/{eigenschaft mit _}. Dort steht unser
 * Wert, und das Plugin merkt sich den Schluessel; was Rank Math nicht ausgegeben
 * hat, kommt danach in wp_head. Bilder: unsere statt der Seitenbilder (Beitragsbild,
 * Bild im Inhalt, Standardbild).
 */
final class RankMathHead
{
    /** Schluessel, deren Tag Rank Math ausgibt und deren Wert wir dort setzen */
    private const SOCIAL_KEYS = ['og:type', 'og:title', 'og:description', 'og:url', 'twitter:card', 'twitter:title', 'twitter:description'];

    /** Bildwerte: Rank Math gibt sie aus den Bildern aus addImages() aus */
    private const IMAGE_KEYS = ['og:image', 'og:image:width', 'og:image:height', 'og:image:alt'];

    private \Closure $responsible;

    /** @var array<string, true> Meta-Schluessel, die Rank Math mit unserem Wert ausgegeben hat */
    private array $printed = [];

    public function __construct(
        private readonly PageState $state,
        ?\Closure $responsible = null,
        private readonly HeadPrinter $printer = new HeadPrinter(),
    ) {
        $this->responsible = $responsible ?? static fn (): bool => HeadOutput::adapter() === HeadOutput::RANK_MATH;
    }

    public function register(): void
    {
        add_filter('rank_math/frontend/title', [$this, 'title']);
        add_filter('rank_math/frontend/description', [$this, 'description']);
        add_filter('rank_math/frontend/robots', [$this, 'robots']);
        add_filter('rank_math/frontend/canonical', [$this, 'canonical']);

        foreach ([...self::SOCIAL_KEYS, ...self::IMAGE_KEYS] as $key) {
            $network = str_starts_with($key, 'twitter:') ? 'twitter' : 'facebook';
            add_filter(
                'rank_math/opengraph/' . $network . '/' . str_replace(':', '_', $key),
                fn (mixed $content): mixed => $this->social($key, $content),
            );
        }
        add_action('rank_math/opengraph/facebook/add_images', [$this, 'addImages']);
        foreach (['featured', 'content', 'default'] as $source) {
            add_filter('rank_math/opengraph/pre_set_' . $source . '_image', [$this, 'skipPageImages']);
        }

        // nach Rank Maths Kopf (wp_head, Prioritaet 1)
        add_action('wp_head', [$this, 'printHead'], 99);
    }

    public function title(mixed $title): mixed
    {
        $state = $this->active();
        if ($state === null || $state->title === null) {
            return $title;
        }

        return SeoTitle::merge(is_string($title) ? $title : '', $this->state->pageTitle, $state->title);
    }

    public function description(mixed $description): mixed
    {
        $value = $this->active()?->first('description');
        if ($value === null) {
            return $description;
        }
        $this->printed['description'] = true;

        return $value;
    }

    public function robots(mixed $robots): mixed
    {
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

    public function canonical(mixed $canonical): mixed
    {
        $state = $this->active();
        if ($state === null || !is_string($canonical)) {
            return $canonical;
        }
        $value = $state->canonicalFor($canonical, $this->state->context->get ?? []);

        return $value !== null && $value !== '' ? $value : $canonical;
    }

    /**
     * Wert eines Tags, den Rank Math gleich ausgibt. Bildwerte bleiben (sie kommen
     * schon aus addImages), werden aber als ausgegeben vermerkt.
     */
    public function social(string $key, mixed $content): mixed
    {
        $state = $this->active();
        $value = $state?->first($key);
        if ($value === null || $content === '' || $content === null) {
            return $content;
        }
        $this->printed[$key] = true;

        return in_array($key, self::IMAGE_KEYS, true) ? $content : $value;
    }

    /**
     * Unsere Bilder fuer Rank Math (Objekt RankMath\OpenGraph\Image); Breite, Hoehe
     * und Alternativtext gehoeren zum ersten.
     */
    public function addImages(object $image): void
    {
        $state = $this->active();
        if ($state === null || !method_exists($image, 'add_image')) {
            return;
        }
        foreach ($state->meta['og:image'] ?? [] as $index => $url) {
            $attachment = ['url' => $url];
            if ($index === 0) {
                foreach (['width', 'height'] as $size) {
                    $value = $state->first('og:image:' . $size);
                    if ($value !== null && ctype_digit($value)) {
                        $attachment[$size] = (int) $value;
                    }
                }
                $alt = $state->first('og:image:alt');
                if ($alt !== null) {
                    $attachment['alt'] = $alt;
                }
            }
            $image->add_image($attachment);
        }
    }

    /**
     * Seitenbilder ueberspringen, wenn das Backend Bilder liefert (Rank Math:
     * truthy = ueberspringen).
     */
    public function skipPageImages(mixed $skip): mixed
    {
        return ($this->active()?->meta['og:image'] ?? []) !== [] ? true : $skip;
    }

    public function printHead(): void
    {
        $state = $this->active();
        if ($state !== null) {
            echo $this->printer->html($state, array_keys($this->printed)); // phpcs:ignore WordPress.Security.EscapeOutput -- HeadPrinter escaped
        }
    }

    private function active(): ?HeadState
    {
        return HeadOutput::active($this->state, ($this->responsible)());
    }
}

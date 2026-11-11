<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

use Werkraum\Ausstello\Request\PageState;

/**
 * Kopf ohne SEO-Plugin (Spec Abschnitt 6, Namen laut Spike): Titel ueber
 * document_title_parts (Seitenname bleibt), Canonical ueber get_canonical_url,
 * Robots ueber wp_robots (nur verschaerfen), Description, Open Graph, Twitter,
 * Links und JSON-LD selbst in wp_head - jeder Tag genau einmal.
 */
final readonly class CoreHead
{
    public function __construct(private PageState $state, private HeadPrinter $printer = new HeadPrinter())
    {
    }

    public function register(): void
    {
        add_filter('document_title_parts', [$this, 'titleParts']);
        add_filter('get_canonical_url', [$this, 'canonical']);
        add_filter('wp_robots', [$this, 'robots']);
        add_action('wp_head', [$this, 'printHead'], 1);
    }

    /**
     * @param array<string, string> $parts
     * @return array<string, string>
     */
    public function titleParts(array $parts): array
    {
        $title = $this->active()?->title;
        if ($title !== null) {
            $parts['title'] = $title;
        }

        return $parts;
    }

    public function canonical(mixed $url): mixed
    {
        $state = $this->active();
        if ($state === null || !is_string($url)) {
            return $url;
        }

        return $state->canonicalFor($url, $this->state->context->get ?? []) ?? $url;
    }

    /**
     * @param array<string, bool|string> $robots
     * @return array<string, bool|string>
     */
    public function robots(array $robots): array
    {
        $state = $this->active();
        if ($state === null || $state->robots === null) {
            return $robots;
        }
        if ($state->noindex()) {
            $robots['noindex'] = true;
            unset($robots['index']);
        }
        if ($state->nofollow()) {
            $robots['nofollow'] = true;
            unset($robots['follow']);
        } elseif (empty($robots['nofollow']) && in_array('follow', array_map('trim', explode(',', strtolower($state->robots))), true)) {
            $robots['follow'] = true;
        }

        return $robots;
    }

    public function printHead(): void
    {
        $state = $this->active();
        if ($state !== null) {
            echo $this->printer->html($state); // phpcs:ignore WordPress.Security.EscapeOutput -- HeadPrinter escaped
        }
    }

    private function active(): ?HeadState
    {
        return HeadOutput::active($this->state, HeadOutput::adapter() === HeadOutput::CORE);
    }
}

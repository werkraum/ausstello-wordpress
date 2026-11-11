<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

use Werkraum\Ausstello\Client\Envelope;
use Werkraum\Ausstello\Head\HeadRules;
use Werkraum\Ausstello\Head\HeadState;

/**
 * Was diese Anfrage ueber ausstello weiss: Envelopes je Element-Anfrage, der
 * Detail-Envelope, der Kopf und der Status. Eine Instanz je Anfrage, geteilt von
 * Prefetch, Renderer, Kopf und Assets.
 */
final class PageState
{
    public readonly HeadRules $head;
    public ?RequestContext $context = null;
    public ?Envelope $detail = null;
    public int $status = 200;
    /** Titel der aufgerufenen Seite (roh), fuer den Titel mit SEO-Plugin */
    public string $pageTitle = '';
    private bool $detailRendered = false;
    private ?HeadState $urlHead = null;
    /** @var array<string, Envelope> */
    private array $envelopes = [];

    public function __construct()
    {
        $this->head = new HeadRules();
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function key(string $type, array $query): string
    {
        return $type . '|' . sha1(http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    }

    public function envelope(string $key): ?Envelope
    {
        return $this->envelopes[$key] ?? null;
    }

    public function remember(string $key, Envelope $envelope): void
    {
        $this->envelopes[$key] = $envelope;
    }

    public function detailRendered(): bool
    {
        return $this->detailRendered;
    }

    public function markDetailRendered(): void
    {
        $this->detailRendered = true;
    }

    public function setUrlHead(HeadState $state): void
    {
        $this->urlHead = $state;
    }

    /**
     * Kopf aus den Envelopes; was dort fehlt (Titel, Robots, Canonical), kommt aus
     * den Regeln der Adresse, falls die Seite eine Liste hat, deren Envelope vor der
     * Ausgabe unbekannt ist (Seitenbaukasten).
     */
    public function headState(): HeadState
    {
        $state = $this->head->state();
        $url = $this->urlHead;
        if ($url === null) {
            return $state;
        }

        return new HeadState(
            $state->title ?? $url->title,
            $state->meta,
            $state->robots ?? $url->robots,
            $state->canonical ?? $url->canonical,
            $state->links,
            $state->jsonLd,
            $state->css,
            $state->js,
            $state->inlineCss,
            true,
        );
    }
}

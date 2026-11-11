<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Output;

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Client\Log;
use Werkraum\Ausstello\Head\HeadRules;
use Werkraum\Ausstello\Head\HeadState;
use Werkraum\Ausstello\Request\ElementSettings;
use Werkraum\Ausstello\Request\ListQueryBuilder;
use Werkraum\Ausstello\Request\PageState;
use Werkraum\Ausstello\Request\RequestContext;

/**
 * Gemeinsame Ausgabe fuer Bloecke und Shortcodes. Das html des Envelopes geht
 * unveraendert hinaus; eigene Texte sind escaped.
 */
final readonly class Renderer
{
    /**
     * @param \Closure(): RequestContext $context Anfrage, falls Prefetch nicht lief
     * @param \Closure(HeadState): void $enqueueLate Assets nachtraeglich einreihen (Rueckfall)
     * @param \Closure(): bool $isEditor Vorschau im Editor (ServerSideRender)
     */
    public function __construct(
        private EnvelopeClient $client,
        private ListQueryBuilder $builder,
        private PageState $state,
        private Log $log,
        private \Closure $context,
        private \Closure $enqueueLate,
        private \Closure $isEditor,
    ) {
    }

    public function render(ElementSettings $settings): string
    {
        return $settings->type === 'detail' ? $this->detail() : $this->list($settings);
    }

    private function detail(): string
    {
        if ($this->state->detailRendered()) {
            return '';
        }
        $envelope = $this->state->detail;
        if ($envelope === null) {
            return ($this->isEditor)() ? self::notice(__('Hier erscheint der Termin.', 'ausstello'), 'ausstello-placeholder') : '';
        }
        if (!$envelope->available) {
            $this->state->markDetailRendered();

            return self::notice(__('Termin derzeit nicht verfügbar.', 'ausstello'));
        }
        if ($envelope->isNotFound()) {
            return '';
        }
        $this->state->markDetailRendered();

        return $envelope->html;
    }

    private function list(ElementSettings $settings): string
    {
        $context = $this->state->context ?? ($this->context)();
        $query = $this->builder->build($settings, $context->get, $context->basePath());
        $key = PageState::key($settings->type, $query);
        $envelope = $this->state->envelope($key);
        if ($envelope === null) {
            // Rueckfall: Element erst beim Rendern bekannt (Seitenbaukasten, Widget).
            // HTML vollstaendig, Assets spaet (Spike Abschnitt 1 und 2).
            $envelope = $this->client->envelope('liste', $query);
            $this->state->remember($key, $envelope);
            if ($envelope->available) {
                $late = new HeadRules();
                $late->apply($envelope, '');
                ($this->enqueueLate)($late->state());
                if ($envelope->isNotFound()) {
                    $this->log->warning('Liste antwortet mit 404 - Backend-Adresse und Vorauswahl pruefen', ['query' => $query]);
                }
            }
        }
        if (!$envelope->available) {
            return self::notice(__('Termine derzeit nicht verfügbar.', 'ausstello'));
        }

        return $envelope->html;
    }

    private static function notice(string $text, string $class = 'ausstello-unavailable'): string
    {
        return '<div class="ausstello"><p class="' . esc_attr($class) . '">' . esc_html($text) . '</p></div>';
    }
}

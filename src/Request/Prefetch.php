<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Client\Log;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Head\UrlHeadRules;
use Werkraum\Ausstello\Pages\PageScanner;

/**
 * Holt vor der Ausgabe alles, was die Seite braucht, und legt den Status fest
 * (Spec Abschnitt 5). Detail kommt aus der Adresse, Liste und Teaser aus dem
 * Inhalt. Reihenfolge der Statusentscheidung wie TYPO3 EventController::detailAction:
 * ungueltiges/fehlendes Segment -> 404 ohne Abruf, Backend weg -> 503, Termin
 * unbekannt -> 404.
 */
final readonly class Prefetch
{
    public function __construct(
        private EnvelopeClient $client,
        private PageScanner $scanner,
        private ListQueryBuilder $builder,
        private Settings $settings,
        private PageState $state,
        private Log $log,
    ) {
    }

    /**
     * @return int HTTP-Status fuer die Seite (200, 404, 503)
     */
    public function run(RequestContext $context, PageInfo $page): int
    {
        $this->state->context = $context;
        $this->state->pageTitle = $page->title;
        $elements = $this->scanner->scan($page->content);
        $entry = $page->registryEntry;
        $types = array_fill_keys(array_map(static fn ($e): string => $e->type, $elements), true);
        $hasDetail = isset($types['detail']) || ($entry['detail'] ?? false);
        $hasListOrTeaser = isset($types['list']) || isset($types['teaser']) || ($entry['list'] ?? false) || ($entry['teaser'] ?? false);

        $status = 200;
        if ($context->termin !== '') {
            $status = $this->detail($context, $page);
            if ($status === 404) {
                return $this->state->status = 404;
            }
        } elseif ($hasDetail && !$hasListOrTeaser) {
            // Detailseite ohne Termin aufgerufen
            return $this->state->status = 404;
        }

        $foundList = false;
        foreach ($elements as $element) {
            if ($element->type === 'detail') {
                continue;
            }
            $foundList = $foundList || $element->type === 'list';
            $query = $this->builder->build($element->settings, $context->get, $context->basePath());
            $key = PageState::key($element->type, $query);
            if ($this->state->envelope($key) !== null) {
                continue;
            }
            $envelope = $this->client->envelope('liste', $query);
            $this->state->remember($key, $envelope);
            if (!$envelope->available) {
                continue;
            }
            if ($envelope->isNotFound()) {
                $this->log->warning('Liste antwortet mit 404 - Backend-Adresse und Vorauswahl pruefen', ['query' => $query]);
            }
            $this->state->head->apply($envelope, $page->title);
        }

        // Liste, die der Scanner nicht sieht (Seitenbaukasten): Kopf aus der Adresse
        if (($entry['list'] ?? false) && !$foundList) {
            $this->state->setUrlHead(UrlHeadRules::forList($context->get, $page->url, $page->title));
        }

        return $this->state->status = $status;
    }

    private function detail(RequestContext $context, PageInfo $page): int
    {
        $segment = $context->termin;
        if (!Segment::isValid($segment) || $context->lastSegment() !== $segment) {
            return 404;
        }
        $listPath = $this->settings->listPagePath();
        $envelope = $this->client->envelope('termin/' . rawurlencode($segment), $listPath !== null ? ['base' => $listPath] : []);
        $this->state->detail = $envelope;
        if (!$envelope->available) {
            return 503;
        }
        if ($envelope->isNotFound()) {
            return 404;
        }
        $this->state->head->apply($envelope, $page->title);

        return 200;
    }
}

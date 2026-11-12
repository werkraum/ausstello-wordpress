<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Output;

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Head\HeadRules;

/**
 * Das Stylesheet und die Farbvariablen des Backends auch im Block-Editor, damit
 * die Vorschau aussieht wie die Seite. enqueue_block_assets laeuft im Editor
 * (auch im iframe) und im Frontend; hier nur im Admin, im Frontend kommen die
 * Assets mit dem Envelope der Seite. Die Adressen liefert ein kleiner,
 * gecachter Teaser-Envelope - das CSS ist fuer alle Ansichten dasselbe.
 *
 * Abschaltbar (Einstellung "Editor-Vorschau im ausstello-Design"): EDITOR_CSS
 * haengt an Klassen des Backend-Markups; aendert sich das, kann die Vorschau im
 * Editor wieder stoeren - die Redaktion arbeitet dann mit der schlichten Vorschau
 * weiter. Die Ausgabe im Frontend betrifft das nie.
 */
final readonly class EditorAssets
{
    public const QUERY = ['view' => 'teaser', 'perPage' => 1];

    /**
     * Im Editor laeuft das Backend-JS nicht; die Vorschau zeigt die Ausgabe ohne JS.
     * Seit der Filterleiste mit Progressive Enhancement (Backend, MAINAUSSTELLO-162,
     * Klasse .ausstello-enhanced) ist das ein bedienbares Formular mit nativen Feldern,
     * das Modal ist ohne JS unsichtbar. Diese Regel braucht es nur noch fuer Backends
     * davor, deren CSS das Modal als bildschirmfuellendes weisses Overlay zeigte, das
     * erst das JS versteckte. Entfaellt, sobald alle Instanzen neuer sind.
     */
    public const EDITOR_CSS = '.ausstello .ausstello-form-modal{display:none!important}';

    public function __construct(private EnvelopeClient $client, private Assets $assets, private Settings $settings)
    {
    }

    public function register(): void
    {
        add_action('enqueue_block_assets', [$this, 'enqueue']);
    }

    public function enqueue(): void
    {
        if (!is_admin() || !$this->settings->editorStyles()) {
            return;
        }
        $envelope = $this->client->envelope('liste', self::QUERY);
        if (!$envelope->available) {
            return;
        }
        $rules = new HeadRules();
        $rules->apply($envelope, '');
        $handle = $this->assets->enqueueStyles($rules->state());
        if ($handle !== null) {
            Assets::addInlineOnce($handle, self::EDITOR_CSS);
        }
    }
}

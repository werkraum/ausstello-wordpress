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
     * Nur im Editor, wo das Backend-JS nicht laeuft (die Vorschau soll nicht reagieren):
     * - Das Filter-Modal fuer Mobilgeraete ist im Backend-CSS ein bildschirmfuellendes
     *   weisses Overlay, das erst das JS versteckt.
     * - Orte und Kategorien sind native Mehrfachauswahlen, die erst TomSelect zum
     *   Aufklappfeld macht; ohne JS schauen die Eintraege aus dem 44 px hohen Feld.
     *   Kasten, Beschriftung und Pfeil bleiben wie im geschlossenen Feld.
     */
    public const EDITOR_CSS = '.ausstello .ausstello-form-modal{display:none!important}'
        . '.ausstello form select[multiple]{overflow:hidden}'
        . '.ausstello form select[multiple] option{display:none;color:transparent}';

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

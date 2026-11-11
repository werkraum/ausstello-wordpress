<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Output;

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Head\HeadRules;

/**
 * Das Stylesheet und die Farbvariablen des Backends auch im Block-Editor, damit
 * die Vorschau aussieht wie die Seite. enqueue_block_assets laeuft im Editor
 * (auch im iframe) und im Frontend; hier nur im Admin, im Frontend kommen die
 * Assets mit dem Envelope der Seite. Die Adressen liefert ein kleiner,
 * gecachter Teaser-Envelope - das CSS ist fuer alle Ansichten dasselbe.
 */
final readonly class EditorAssets
{
    public const QUERY = ['view' => 'teaser', 'perPage' => 1];

    /**
     * Nur im Editor: Das Filter-Modal fuer Mobilgeraete ist im Backend-CSS ein
     * bildschirmfuellendes weisses Overlay, das erst das Backend-JS versteckt.
     * Das JS laeuft im Editor nicht (die Vorschau soll nicht reagieren).
     */
    public const EDITOR_CSS = '.ausstello .ausstello-form-modal{display:none!important}';

    public function __construct(private EnvelopeClient $client, private Assets $assets)
    {
    }

    public function register(): void
    {
        add_action('enqueue_block_assets', [$this, 'enqueue']);
    }

    public function enqueue(): void
    {
        if (!is_admin()) {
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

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
        $this->assets->enqueueStyles($rules->state());
    }
}

<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Output;

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Head\HeadRules;
use Werkraum\Ausstello\Head\HeadState;

/**
 * Stylesheet, Farbvariablen und Skript des Backends auch im Block-Editor, damit
 * die Vorschau aussieht wie die Seite. Die Adressen liefert ein kleiner,
 * gecachter Listen-Envelope (nur er nennt das Ausgabe-Skript; CSS und Skript sind
 * fuer alle Ansichten dieselben).
 *
 * - Stylesheet und Variablen: enqueue_block_assets laeuft im Editor (auch im
 *   iframe) und im Frontend; hier nur im Admin, im Frontend kommen die Assets mit
 *   dem Envelope der Seite.
 * - Skript: enqueue_block_editor_assets (nur das Editor-Fenster) gibt dem Editor-JS
 *   die Modul-Adressen mit (window.ausstelloEditor.modules). Das Editor-JS laedt sie
 *   in das Dokument der Vorschau (meist das Editor-iframe) und loest nach jedem
 *   Neuzeichnen ausstello:scan aus. So zeigt die Vorschau die Filterleiste wie die
 *   Seite (Aufklappfelder, Datumsauswahl, Tag-Chips). Bedienen laesst sie sich nicht:
 *   der Vorschau-Container ist inert (assets/editor/edit.js).
 *
 * Abschaltbar (Einstellung "Editor-Vorschau im ausstello-Design"): dann weder CSS
 * noch Skript, die Redaktion arbeitet mit der schlichten Vorschau weiter. Die
 * Ausgabe im Frontend betrifft das nie.
 */
final readonly class EditorAssets
{
    public const QUERY = ['perPage' => 1];

    /**
     * Rueckfall, solange das Skript (noch) nicht gelaufen ist oder nicht laden kann
     * (Backend-Host gesperrt): Backends vor der Filterleiste mit Progressive
     * Enhancement (MAINAUSSTELLO-162) zeigen das Filter-Modal im CSS als
     * bildschirmfuellendes weisses Overlay, das erst ihr JS versteckt. Neuere
     * Backends zeigen es ohne .active nie; dort aendert die Regel nichts.
     */
    public const EDITOR_CSS = '.ausstello .ausstello-form-modal{display:none!important}';

    public function __construct(private EnvelopeClient $client, private Assets $assets, private Settings $settings)
    {
    }

    public function register(): void
    {
        add_action('enqueue_block_assets', [$this, 'enqueue']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueueScripts']);
    }

    public function enqueue(): void
    {
        $state = $this->state();
        if ($state === null) {
            return;
        }
        $handle = $this->assets->enqueueStyles($state);
        if ($handle !== null) {
            Assets::addInlineOnce($handle, self::EDITOR_CSS);
        }
    }

    /**
     * Modul-Adressen fuer das Editor-JS. Ohne registriertes Editor-JS (Build fehlt)
     * oder ohne Skript im Envelope bleibt die Vorschau im Zustand ohne JS.
     */
    public function enqueueScripts(): void
    {
        $state = $this->state();
        if ($state === null || $state->js === [] || !wp_script_is(Blocks::EDITOR_SCRIPT, 'registered')) {
            return;
        }
        $data = 'window.ausstelloEditor=' . wp_json_encode(['modules' => array_values($state->js)]) . ';';
        $before = wp_scripts()->get_data(Blocks::EDITOR_SCRIPT, 'before');
        if (!is_array($before) || !in_array($data, $before, true)) {
            wp_add_inline_script(Blocks::EDITOR_SCRIPT, $data, 'before');
        }
    }

    private function state(): ?HeadState
    {
        if (!is_admin() || !$this->settings->editorStyles()) {
            return null;
        }
        $envelope = $this->client->envelope('liste', self::QUERY);
        if (!$envelope->available) {
            return null;
        }
        $rules = new HeadRules();
        $rules->apply($envelope, '');

        return $rules->state();
    }
}

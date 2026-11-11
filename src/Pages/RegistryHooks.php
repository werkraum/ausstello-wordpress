<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Pages;

use Werkraum\Ausstello\Config\Settings;

/**
 * Baut die Registry neu auf, wenn sich Seiten oder wiederverwendbare Bloecke
 * aendern (speichern, Status, loeschen, verschieben). Gesammelt und einmal am
 * Ende der Anfrage, auch bei Massenbearbeitung. Aendern sich die Detailseiten,
 * merkt sich das Plugin, dass die Rewrite-Regeln neu erzeugt werden muessen.
 */
final class RegistryHooks
{
    public const REWRITE_DIRTY_OPTION = 'ausstello_rewrite_dirty';
    private const POST_TYPES = ['page', 'wp_block'];

    private bool $pending = false;

    public function register(): void
    {
        add_action('save_post', [$this, 'onPostChange'], 10, 2);
        add_action('deleted_post', [$this, 'onPostChange'], 10, 2);
    }

    public function onPostChange(int $postId, mixed $post = null): void
    {
        if (!$post instanceof \WP_Post || !in_array($post->post_type, self::POST_TYPES, true)) {
            return;
        }
        if (wp_is_post_revision($postId) !== false || wp_is_post_autosave($postId) !== false) {
            return;
        }
        if (!$this->pending) {
            $this->pending = true;
            add_action('shutdown', [$this, 'rebuild']);
        }
    }

    public function rebuild(): void
    {
        $this->pending = false;
        self::rebuildNow();
    }

    /**
     * Auch fuer Aktivierung und geaenderte Einstellungen.
     */
    public static function rebuildNow(): PageRegistry
    {
        $old = PageRegistry::fromOption();
        $new = PageRegistry::build(new WpPageSource(), PageScanner::forWordPress(), Settings::fromWordPress());
        update_option(PageRegistry::OPTION, $new->toArray(), true);
        if ($new->hash() !== $old->hash()) {
            update_option(self::REWRITE_DIRTY_OPTION, 1, true);
        }

        return $new;
    }
}

<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

use Werkraum\Ausstello\Output\Assets;
use Werkraum\Ausstello\Pages\PageRegistry;
use Werkraum\Ausstello\Routing\DetailRoutes;

/**
 * Bindet Prefetch an WordPress: Action wp, Prioritaet 20 (nach der
 * Schraegstrich-Regel, die Abfrage steht schon), Status 404/503 setzen, Assets
 * frueh einreihen. Nicht erst template_redirect: Rank Math legt auf wp (25) Titel
 * und Canonical der Seite fest und behaelt sie - bis dahin muss der Kopf stehen.
 */
final readonly class PrefetchHooks
{
    /** Vor Rank Math (wp, 25), nach SlashPolicy (wp, 19) */
    public const PRIORITY = 20;

    public function __construct(
        private Prefetch $prefetch,
        private PageState $state,
        private Assets $assets,
    ) {
    }

    public function register(): void
    {
        add_action('wp', [$this, 'run'], self::PRIORITY);
        add_action('wp_enqueue_scripts', [$this, 'enqueue']);
    }

    public function run(): void
    {
        if (is_admin() || is_feed() || !is_page()) {
            return;
        }
        $post = get_queried_object();
        if (!$post instanceof \WP_Post) {
            return;
        }
        $context = RequestContext::fromGlobals((string) get_query_var(DetailRoutes::QUERY_VAR));
        $page = new PageInfo(
            $post->ID,
            $post->post_title,
            $post->post_content,
            (string) get_permalink($post),
            PageRegistry::fromOption()->page($post->ID),
        );

        $status = $this->prefetch->run($context, $page);
        if ($status === 404) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
        } elseif ($status === 503) {
            status_header(503);
            header('Retry-After: 30');
            nocache_headers();
        }
    }

    public function enqueue(): void
    {
        if ($this->state->status !== 404) {
            $this->assets->enqueue($this->state->headState());
        }
    }
}

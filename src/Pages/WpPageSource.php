<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Pages;

/**
 * Seiten aus der WordPress-Datenbank. Kandidaten ueber eine LIKE-Abfrage statt
 * ueber alle Seiten - der Scanner prueft danach genau.
 */
final class WpPageSource implements PageSource
{
    public function candidatePages(): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT ID, post_content FROM {$wpdb->posts}
             WHERE post_type = 'page' AND post_status = 'publish'
               AND (post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s)",
            '%' . $wpdb->esc_like('wp:ausstello/') . '%',
            '%' . $wpdb->esc_like('[ausstello_') . '%',
            '%' . $wpdb->esc_like('wp:block ') . '%',
        ), ARRAY_A);

        $pages = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $pages[] = ['id' => (int) $row['ID'], 'content' => (string) $row['post_content']];
        }

        return $pages;
    }

    public function publishedPage(int $id): ?array
    {
        $post = get_post($id);
        if (!$post instanceof \WP_Post || $post->post_type !== 'page' || $post->post_status !== 'publish') {
            return null;
        }

        return ['id' => $post->ID, 'content' => $post->post_content];
    }

    public function path(int $id): string
    {
        if (get_option('show_on_front') === 'page' && (int) get_option('page_on_front') === $id) {
            return '/';
        }

        return '/' . trim((string) get_page_uri($id), '/');
    }
}

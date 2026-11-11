<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Sitemap;

/**
 * Die eigene Adresse einer Detailseite ohne Termin ist ein 404 (Spec Abschnitt 4)
 * und gehoert in keine Sitemap: Kern, Yoast und Rank Math (Filter laut Spike).
 */
final readonly class ExcludeDetailPages
{
    /**
     * @param \Closure(): list<int> $pageIds Detailseiten ohne Liste/Teaser (PageRegistry::detailOnlyPages)
     */
    public function __construct(private \Closure $pageIds)
    {
    }

    /**
     * wp_sitemaps_posts_query_args
     *
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public function core(array $args, string $postType): array
    {
        if ($postType !== 'page') {
            return $args;
        }
        $existing = is_array($args['post__not_in'] ?? null) ? $args['post__not_in'] : [];
        $args['post__not_in'] = array_values(array_unique([...$existing, ...($this->pageIds)()]));

        return $args;
    }

    /**
     * wpseo_exclude_from_sitemap_by_post_ids
     *
     * @return list<int>
     */
    public function yoast(mixed $ids): array
    {
        $existing = is_array($ids) ? array_values(array_map('intval', $ids)) : [];

        return array_values(array_unique([...$existing, ...($this->pageIds)()]));
    }

    /**
     * rank_math/sitemap/entry: false laesst den Eintrag weg.
     */
    public function rankMath(mixed $url, mixed $type = null, mixed $object = null): mixed
    {
        if ($type === 'post' && is_object($object) && isset($object->ID) && in_array((int) $object->ID, ($this->pageIds)(), true)) {
            return false;
        }

        return $url;
    }
}

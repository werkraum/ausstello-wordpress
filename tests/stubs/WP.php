<?php

declare(strict_types=1);

// Minimaler Ersatz fuer WP und WP_Post in Unit-Tests ohne WordPress.
// Nicht von PHPStan analysiert; dort gelten die Klassen aus den WordPress-Stubs.
if (!class_exists('WP')) {
    class WP
    {
        public string $request = '';
    }
}
if (!class_exists('WP_Post')) {
    class WP_Post
    {
        public int $ID = 0;
        public string $post_type = 'page';
        public string $post_status = 'publish';
        public string $post_content = '';

        // Wie WP_Post::__construct(): Felder aus einem Objekt uebernehmen
        public function __construct(object $post)
        {
            foreach (get_object_vars($post) as $key => $value) {
                $this->$key = $value;
            }
        }
    }
}

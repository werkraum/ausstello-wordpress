<?php

declare(strict_types=1);

// Minimaler Ersatz fuer WP_Error in Unit-Tests ohne WordPress (Brain Monkey bringt keine Klassen mit).
// Nicht von PHPStan analysiert; dort gilt die Klasse aus den WordPress-Stubs.
if (!class_exists('WP_Error')) {
    class WP_Error
    {
        public function __construct(private string $code = '', private string $message = '')
        {
        }

        public function get_error_code(): string
        {
            return $this->code;
        }

        public function get_error_message(): string
        {
            return $this->message;
        }
    }
}

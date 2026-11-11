<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

/**
 * Feld "Backend-Adresse" mit Basic Auth (Spec Abschnitt 2): Gespeichert wird eine
 * Adresse https://benutzer:passwort@host[:port] (Teile URL-kodiert), wie TYPO3. Das
 * Formular zeigt die Adresse ohne Passwort und ein eigenes Passwortfeld, das leer
 * bleibt: leer gelassen behaelt es das gespeicherte Passwort - aber nur fuer
 * denselben Benutzer und Host, sonst ginge es an einen anderen Server.
 */
final class BackendUrlField
{
    public static function display(string $stored): string
    {
        $parts = self::parts($stored);
        if ($parts === null) {
            return '';
        }

        return self::build($parts['host'], $parts['port'], $parts['user'], null);
    }

    public static function hasPassword(string $stored): bool
    {
        return (self::parts($stored)['pass'] ?? '') !== '';
    }

    public static function combine(string $urlInput, string $passwordInput, bool $removePassword, string $stored): string
    {
        $input = self::parts($urlInput);
        if ($input === null) {
            return '';
        }
        $user = $input['user'];
        $pass = null;
        if ($user !== '') {
            if ($input['pass'] !== '') {
                $pass = $input['pass'];
            } elseif ($passwordInput !== '') {
                $pass = rawurlencode($passwordInput);
            } elseif (!$removePassword) {
                $old = self::parts($stored);
                if ($old !== null && $old['pass'] !== '' && $old['user'] === $user && $old['host'] === $input['host'] && $old['port'] === $input['port']) {
                    $pass = $old['pass'];
                }
            }
        }

        return self::build($input['host'], $input['port'], $user, $pass);
    }

    /**
     * Teile roh (Benutzer und Passwort URL-kodiert wie eingegeben, kanonisch neu kodiert).
     *
     * @return array{host: string, port: int|null, user: string, pass: string}|null
     */
    private static function parts(string $url): ?array
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $url) !== 1) {
            $url = 'https://' . $url;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['host'] ?? '') === '') {
            return null;
        }

        return [
            'host' => strtolower($parts['host']),
            'port' => $parts['port'] ?? null,
            'user' => rawurlencode(rawurldecode($parts['user'] ?? '')),
            'pass' => rawurlencode(rawurldecode($parts['pass'] ?? '')),
        ];
    }

    private static function build(string $host, ?int $port, string $user, ?string $pass): string
    {
        $auth = $user !== '' ? $user . ($pass !== null && $pass !== '' ? ':' . $pass : '') . '@' : '';

        return 'https://' . $auth . $host . ($port !== null ? ':' . $port : '');
    }
}

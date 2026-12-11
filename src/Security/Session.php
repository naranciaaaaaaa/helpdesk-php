<?php

namespace App\Security;

// Seule classe qui touche à la session PHP
class Session
{
    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_start([
            'name'            => 'HELPDESK',
            'use_strict_mode' => true,      // refuse un identifiant de session inventé
            'cookie_httponly' => true,      // cookie illisible en JavaScript
            'cookie_samesite' => 'Lax',     // cookie non envoyé par un formulaire d'un autre site
            'cookie_secure'   => $this->isHttps(),
        ]);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    // Change l'identifiant de session et efface l'ancien
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    // Efface les données, le cookie du navigateur et le fichier de session
    public function destroy(): void
    {
        $_SESSION = [];

        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => 1,
            'path'     => $cookie['path'],
            'domain'   => $cookie['domain'],
            'secure'   => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);

        session_destroy();
    }

    private function isHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
}

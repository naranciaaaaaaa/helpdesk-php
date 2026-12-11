<?php

// Paramètres de connexion à MySQL, réunis à un seul endroit.
// Ordre de priorité : variable d'environnement, puis fichier .env, puis valeur locale par défaut.

$env = [];
$file = __DIR__ . '/../.env';

if (is_file($file)) {
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        // On ignore les commentaires et les lignes sans « = »
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value);
    }
}

$read = function (string $key, string $default) use ($env): string {
    $value = getenv($key);

    return $value !== false ? $value : ($env[$key] ?? $default);
};

// Les valeurs par défaut sont celles d'un WampServer local, jamais celles d'un vrai serveur
return [
    'host'     => $read('DB_HOST', '127.0.0.1'),
    'port'     => $read('DB_PORT', '3306'),
    'name'     => $read('DB_NAME', 'helpdesk'),
    'user'     => $read('DB_USER', 'root'),
    'password' => $read('DB_PASSWORD', ''),
];

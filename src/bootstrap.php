<?php

// Chargement automatique des classes selon la règle PSR-4 :
// le namespace App\ correspond au dossier src/.
// Exemple : App\Entities\Ticket  ->  src/Entities/Ticket.php

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';

    // On ignore les classes qui n'appartiennent pas au projet
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

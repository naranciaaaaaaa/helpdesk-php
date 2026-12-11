<?php

// Test de la connexion PDO (UC-04.2). MySQL doit être démarré.
// Lancement : php tests/scripts/DatabaseConnectionTest.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Database\Database;

echo "=== Jour 4 : connexion PDO ===" . PHP_EOL;

// Les erreurs provoquées exprès ne doivent pas polluer l'affichage
ini_set('error_log', sys_get_temp_dir() . '/helpdesk-tests.log');

$config = require __DIR__ . '/../../config/database.php';

// Connexion avec des paramètres corrects
$pdo = Database::getConnection();
verifier('PDO01', "la connexion fonctionne", $pdo->query('SELECT 1')->fetchColumn() === 1);
verifier('PDO02', "on est bien sur la base demandée", $pdo->query('SELECT DATABASE()')->fetchColumn() === $config['name']);
verifier('PDO03', "deux appels rendent la même connexion", Database::getConnection() === $pdo);
verifier('PDO04', "les erreurs SQL lancent des exceptions", $pdo->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION);
verifier('PDO05', "l'encodage est utf8mb4", $pdo->query('SELECT @@character_set_connection')->fetchColumn() === 'utf8mb4');

// Tente une connexion et retourne le message d'erreur vu par l'utilisateur
function messageDErreur(array $config): string
{
    try {
        Database::connect($config);

        return '';
    } catch (RuntimeException $e) {
        return $e->getMessage();
    }
}

$mauvaiseBase = messageDErreur(['name' => 'base_inexistante'] + $config);
verifier('PDO06', "un nom de base incorrect est refusé", $mauvaiseBase === 'Connexion à la base impossible.');

$mauvaisMotDePasse = messageDErreur(['password' => 'mauvais_mot_de_passe'] + $config);
verifier('PDO07', "un mot de passe incorrect est refusé", $mauvaisMotDePasse === 'Connexion à la base impossible.');

$messages = $mauvaiseBase . $mauvaisMotDePasse;
verifier('PDO08', "le message ne contient ni l'utilisateur, ni la base, ni le mot de passe",
    !str_contains($messages, $config['user'])
    && !str_contains($messages, 'base_inexistante')
    && !str_contains($messages, 'mauvais_mot_de_passe'));

bilanDesTests();

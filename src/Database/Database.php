<?php

namespace App\Database;

use PDO;
use PDOException;
use RuntimeException;

// Connexion à MySQL, centralisée : elle est créée au premier appel puis réutilisée partout.
class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            self::$connection = self::connect(require __DIR__ . '/../../config/database.php');
        }

        return self::$connection;
    }

    // Ouvre une connexion avec les paramètres donnés.
    // Méthode séparée pour pouvoir tester de mauvais paramètres.
    public static function connect(#[\SensitiveParameter] array $config): PDO
    {
        $dsn = "mysql:host={$config['host']};port={$config['port']};"
            . "dbname={$config['name']};charset=utf8mb4";

        try {
            return new PDO($dsn, $config['user'], $config['password'], [
                // Une erreur SQL lance une exception au lieu de passer inaperçue
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // De vraies requêtes préparées, faites par MySQL et pas simulées par PHP
                PDO::ATTR_EMULATE_PREPARES => false,
                // rowCount() d'un UPDATE compte les lignes trouvées, même si rien n'a changé
                \Pdo\Mysql::ATTR_FOUND_ROWS => true,
                // WampServer désactive le mode strict : sans lui, une priorité inconnue
                // serait enregistrée vide au lieu d'être refusée
                \Pdo\Mysql::ATTR_INIT_COMMAND => "SET SESSION sql_mode = 'STRICT_ALL_TABLES'",
            ]);
        } catch (PDOException $exception) {
            // Le détail va dans le journal pour le développeur.
            // L'utilisateur ne voit ni l'identifiant, ni le nom de la base.
            error_log($exception->getMessage());

            throw new RuntimeException('Connexion à la base impossible.');
        }
    }
}

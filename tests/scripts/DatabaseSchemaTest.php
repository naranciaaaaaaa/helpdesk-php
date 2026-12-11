<?php

// Test de la structure de la base et de ses contraintes (UC-04.1).
// Prérequis : MySQL démarré et database/schema.sql exécuté.
// Lancement : php tests/scripts/DatabaseSchemaTest.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Database\Database;

echo "=== Jour 4 : structure et contraintes de la base ===" . PHP_EOL;

$pdo = Database::getConnection();

// Structure : on interroge le catalogue de MySQL
$tables = $pdo->query("
    SELECT TABLE_NAME, ENGINE
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('users', 'tickets')
")->fetchAll(PDO::FETCH_KEY_PAIR);
verifier('BD01', "les tables users et tickets existent", isset($tables['users'], $tables['tickets']));
verifier('BD02', "elles utilisent le moteur InnoDB", array_unique(array_values($tables)) === ['InnoDB']);

// Tout se passe dans une transaction annulée à la fin : la base reste comme avant le test
$pdo->beginTransaction();

$insertUser = $pdo->prepare('INSERT INTO users (firstname, lastname, email, password) VALUES (:firstname, :lastname, :email, :password)');
$insertTicket = $pdo->prepare('INSERT INTO tickets (title, description, priority, user_id) VALUES (:title, :description, :priority, :user_id)');

// Exécute une requête qui doit échouer et retourne le code d'erreur de MySQL (0 si elle a réussi)
function codeErreur(PDOStatement $statement, array $values): int
{
    try {
        $statement->execute($values);

        return 0;
    } catch (PDOException $e) {
        return $e->errorInfo[1];
    }
}

$user = ['firstname' => 'Test', 'lastname' => 'Schema', 'email' => 'test-schema@example.com', 'password' => password_hash('test', PASSWORD_DEFAULT)];
$insertUser->execute($user);
$userId = (int) $pdo->lastInsertId();
verifier('BD03', "un utilisateur de test est inséré", $userId > 0);

$ticket = ['title' => 'Test', 'description' => 'Ticket de test du schéma.', 'priority' => 'normal', 'user_id' => $userId];
$insertTicket->execute($ticket);
$ticketId = (int) $pdo->lastInsertId();

$row = $pdo->query('SELECT * FROM tickets WHERE id = ' . $ticketId)->fetch();
verifier('BD04', "le ticket associé apparaît dans la table", $row['title'] === 'Test' && (int) $row['user_id'] === $userId);
verifier('BD05', "statut open et dates remplis automatiquement", $row['status'] === 'open' && $row['created_at'] !== null && $row['updated_at'] !== null);

// 1452 : clé étrangère, 1062 : doublon, 1265 : valeur hors de la liste ENUM, 1048 : colonne obligatoire, 1451 : ligne utilisée ailleurs
verifier('BD06', "un ticket avec un utilisateur inexistant est bloqué", codeErreur($insertTicket, ['user_id' => 999999] + $ticket) === 1452);
verifier('BD07', "un ticket sans utilisateur est bloqué", codeErreur($insertTicket, ['user_id' => null] + $ticket) === 1048);
verifier('BD08', "deux utilisateurs avec le même e-mail sont refusés", codeErreur($insertUser, $user) === 1062);
verifier('BD09', "une priorité inconnue est refusée", codeErreur($insertTicket, ['priority' => 'enorme'] + $ticket) === 1265);
verifier('BD10', "un utilisateur qui a des tickets ne peut pas être supprimé", codeErreur($pdo->prepare('DELETE FROM users WHERE id = :id'), ['id' => $userId]) === 1451);

$pdo->rollBack();

bilanDesTests();

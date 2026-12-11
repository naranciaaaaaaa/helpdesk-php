<?php

// Scénario complet de création d'un ticket (UC-04.4) : contrôleur -> service -> repository -> MySQL.
// Prérequis : MySQL démarré et database/schema.sql exécuté.
// Lancement : php tests/scripts/TicketWorkflowTest.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Controllers\TicketController;
use App\Database\Database;
use App\Entities\Admin;
use App\Entities\Client;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use App\Services\TicketService;

echo "=== Jour 4 : du contrôleur jusqu'à MySQL ===" . PHP_EOL;

$pdo = Database::getConnection();

// Tout est annulé à la fin : la base reste comme avant le test
$pdo->beginTransaction();

$pdo->prepare("
    INSERT INTO users (firstname, lastname, email, password, role)
    VALUES ('Test', 'Workflow', 'test-workflow@example.com', :password, 'user')
")->execute(['password' => password_hash('test', PASSWORD_DEFAULT)]);

$users = new UserRepository($pdo);
$author = $users->findById((int) $pdo->lastInsertId());
$controller = new TicketController(new TicketService(new TicketRepository($pdo, $users), $users));

$count = fn (): int => (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();

// La ligne est relue en SQL direct : on vérifie ce qu'il y a vraiment dans la base
function ligne(PDO $pdo, int $id): array|false
{
    $statement = $pdo->prepare('SELECT * FROM tickets WHERE id = :id');
    $statement->execute(['id' => $id]);

    return $statement->fetch();
}

$before = $count();

// Création valide
$response = $controller->create([
    'title'       => "L'imprimante ne répond plus",
    'description' => 'Bourrage papier permanent au 2e étage.',
    'priority'    => 'high',
], $author);
verifier('W01', "un ticket valide est créé", $response['success'] === true);

$id = $response['ticket']['id'] ?? 0;
$row = ligne($pdo, $id);
verifier('W02', "le ticket est bien dans la base", $row !== false && $row['title'] === "L'imprimante ne répond plus");
verifier('W03', "son statut est « open » et sa priorité « high »", $row !== false && $row['status'] === 'open' && $row['priority'] === 'high');
verifier('W04', "il est rattaché à son auteur", $row !== false && (int) $row['user_id'] === $author->getId());

// Créations refusées
$refused = [
    'W05' => ['un titre vide',                  ['title' => '  ', 'description' => 'Une description correcte.'], 'titre'],
    'W06' => ['une description trop courte',    ['title' => 'Écran', 'description' => 'En panne'], 'trop courte'],
    'W07' => ['une priorité inconnue',          ['title' => 'Écran', 'description' => 'Une description correcte.', 'priority' => 'critique'], 'Priorité'],
    'W08' => ['un titre de 181 caractères',     ['title' => str_repeat('a', 181), 'description' => 'Une description correcte.'], '180'],
];
foreach ($refused as $code => [$label, $data, $expected]) {
    $response = $controller->create($data, $author);
    verifier($code, $label . " : refus expliqué", $response['success'] === false && str_contains($response['error'], $expected));
}

$ghost = new Client(999999, 'Auteur inconnu', 'inconnu@example.com');
$response = $controller->create(['title' => 'Écran', 'description' => 'Une description correcte.'], $ghost);
verifier('W09', "un auteur qui n'existe pas : refus expliqué", $response['success'] === false && str_contains($response['error'], 'auteur'));

verifier('W10', "les créations refusées n'ont rien ajouté dans la base", $count() === $before + 1);

// Modification du statut, par un administrateur
$admin = new Admin(999998, 'Admin Test', 'admin-test@example.com');
$response = $controller->updateStatus($id, 'waiting', $admin);
verifier('W11', "le statut passe à « waiting » dans la base", $response['success'] === true && ligne($pdo, $id)['status'] === 'waiting');

$response = $controller->updateStatus($id, 'perdu', $admin);
verifier('W12', "un statut inconnu est refusé", $response['success'] === false && ligne($pdo, $id)['status'] === 'waiting');

$controller->updateStatus($id, 'closed', $admin);
$response = $controller->updateStatus($id, 'open', $admin);
verifier('W13', "un ticket fermé ne peut plus changer de statut", $response['success'] === false && ligne($pdo, $id)['status'] === 'closed');

// Séparation des responsabilités : le SQL et PDO ne sont que dans les repositories
$withSql = [];
foreach (['Controllers', 'Services', 'Entities'] as $layer) {
    foreach (glob(__DIR__ . '/../../src/' . $layer . '/*.php') as $file) {
        if (preg_match('/\bPDO\b|\bSELECT \*|\bINSERT INTO\b|\bDELETE FROM\b|->prepare\(/', file_get_contents($file))) {
            $withSql[] = basename($file);
        }
    }
}
verifier('W14', "aucun SQL dans les contrôleurs, les services et les entités", $withSql === []);

$pdo->rollBack();

bilanDesTests();

<?php

// Test du CRUD de TicketRepository dans MySQL (UC-04.3).
// Prérequis : MySQL démarré et database/schema.sql exécuté.
// Lancement : php tests/scripts/TicketCrudTest.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Database\Database;
use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Exceptions\TicketNotFoundException;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;

echo "=== Jour 4 : CRUD des tickets dans MySQL ===" . PHP_EOL;

$pdo = Database::getConnection();

// Tout se passe dans une transaction annulée à la fin : la base reste comme avant le test
$pdo->beginTransaction();

// Un repository neuf à chaque fois : on est sûr de relire la base, pas un objet gardé en mémoire
function repository(PDO $pdo): TicketRepository
{
    return new TicketRepository($pdo, new UserRepository($pdo));
}

function ajouterUtilisateur(PDO $pdo, string $email, string $role): int
{
    $statement = $pdo->prepare('
        INSERT INTO users (firstname, lastname, email, password, role, speciality)
        VALUES (:firstname, :lastname, :email, :password, :role, :speciality)
    ');
    $statement->execute([
        'firstname'  => 'Test',
        'lastname'   => 'Crud',
        'email'      => $email,
        'password'   => password_hash('test', PASSWORD_DEFAULT),
        'role'       => $role,
        'speciality' => $role === 'technician' ? 'Réseau' : null,
    ]);

    return (int) $pdo->lastInsertId();
}

// 1. Utilisateurs de test
$userId = ajouterUtilisateur($pdo, 'test-crud@example.com', 'user');
$technicianId = ajouterUtilisateur($pdo, 'test-crud-tech@example.com', 'technician');

$users = new UserRepository($pdo);
$user = $users->findById($userId);
$technician = $users->findById($technicianId);
verifier('CRUD01', "les utilisateurs sont relus avec la bonne classe", $user?->getName() === 'Test Crud' && $technician instanceof Technician);
verifier('CRUD02', "un utilisateur inexistant donne null", $users->findById(999999) === null);

// 2 et 3. Create
$before = count(repository($pdo)->findAll());
$ticket = new Ticket(null, "L'écran est noir", "Il ne s'allume plus depuis ce matin.", 'high', TicketStatus::OPEN, $user);
$id = repository($pdo)->create($ticket);
verifier('CRUD03', "create() retourne l'identifiant et le donne au ticket", $id > 0 && $ticket->getId() === $id);

$row = $pdo->query('SELECT * FROM tickets WHERE id = ' . $id)->fetch();
verifier('CRUD04', "le ticket existe dans MySQL (apostrophe comprise)", $row !== false && $row['title'] === "L'écran est noir" && $row['priority'] === 'high' && $row['status'] === 'open');

// 4. Read
$found = repository($pdo)->findById($id);
verifier('CRUD05', "findById() retourne un objet Ticket complet", $found instanceof Ticket && $found->getTitle() === "L'écran est noir" && $found->getCreator()->getId() === $userId && $found->getCreatedAt() !== null);
verifier('CRUD06', "findAll() compte un ticket de plus, tous sont des objets Ticket", count(repository($pdo)->findAll()) === $before + 1 && array_all(repository($pdo)->findAll(), fn ($t) => $t instanceof Ticket));
verifier('CRUD07', "findByUserId() ne rend que les tickets de cet utilisateur", array_map(fn (Ticket $t) => $t->getId(), repository($pdo)->findByUserId($userId)) === [$id]);
verifier('CRUD08', "findByUserId() rend une liste vide pour un utilisateur sans ticket", repository($pdo)->findByUserId($technicianId) === []);

// 5 et 6. Update
$found->changeTitle('Écran remplacé');
$found->changeDescription('Nouvel écran installé, reste à le tester.');
$found->changePriority('low');
$found->assignTo($technician);
$found->changeStatus(TicketStatus::WAITING);
verifier('CRUD09', "update() trouve le ticket", repository($pdo)->update($found) === true);

$updated = repository($pdo)->findById($id);
verifier('CRUD10', "les modifications sont enregistrées", $updated->getTitle() === 'Écran remplacé' && $updated->getPriority() === 'low' && $updated->getStatus() === TicketStatus::WAITING);
verifier('CRUD11', "le technicien affecté est enregistré", $updated->getAssignedTechnician()?->getId() === $technicianId);
verifier('CRUD12', "update() sans aucun changement réussit quand même", repository($pdo)->update($updated) === true);

// save() du jour 3 : création sans identifiant, modification avec
$saved = repository($pdo)->save(new Ticket(null, 'Second ticket', 'Créé avec save().', 'normal', TicketStatus::OPEN, $user));
$saved->close();
repository($pdo)->save($saved);
verifier('CRUD13', "save() crée puis modifie le même ticket", repository($pdo)->findById($saved->getId())->isClosed());

// Une tentative d'injection SQL est enregistrée comme un simple texte
$injection = "x'); DELETE FROM tickets; -- ";
$injected = repository($pdo)->save(new Ticket(null, $injection, 'Tentative.', 'normal', TicketStatus::OPEN, $user));
verifier('CRUD14', "une injection SQL dans le titre reste du texte", repository($pdo)->findById($injected->getId())->getTitle() === $injection && repository($pdo)->findById($id) !== null);

// 7 et 8. Delete
verifier('CRUD15', "delete() supprime le ticket", repository($pdo)->delete($id) === true);
verifier('CRUD16', "le ticket n'est plus présent", repository($pdo)->findById($id) === null);
verifier('CRUD17', "le supprimer une seconde fois retourne false", repository($pdo)->delete($id) === false);

// 9. Identifiant inexistant
verifier('CRUD18', "findById() d'un identifiant inexistant donne null", repository($pdo)->findById(999999) === null);
try {
    repository($pdo)->save($updated);
    verifier('CRUD19', "enregistrer un ticket supprimé est signalé", false);
} catch (TicketNotFoundException $e) {
    verifier('CRUD19', "enregistrer un ticket supprimé est signalé", true);
}

$pdo->rollBack();

bilanDesTests();

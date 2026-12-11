<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Controllers\TicketController;
use App\Entities\Admin;
use App\Entities\Client;
use App\Entities\Technician;
use App\Entities\TicketStatus;
use App\Repositories\InMemoryTicketRepository;
use App\Services\TicketService;

echo "=== Jour 3, activité 4 : contrôleur ===" . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
// Jour 4 : chaque action indique qui la demande. L'administrateur a tous les droits.
$admin = new Admin(99, 'Léa Bernard', 'admin@example.com');
$controller = new TicketController(new TicketService(new InMemoryTicketRepository()));

$controller->create(['title' => 'Écran noir', 'description' => 'Le poste ne démarre plus.'], $alice);
$controller->create(['title' => 'Messagerie', 'description' => 'Mot de passe refusé.', 'priority' => 'high'], $alice);

// C01 et C02 : la liste retourne les tickets
$list = $controller->index($admin);
verifier('C01', "index() répond avec succès", $list['success'] === true);
verifier('C02', "index() retourne les deux tickets", count($list['tickets']) === 2 && $list['tickets'][1]['title'] === 'Messagerie');

// C03 : détail avec un identifiant valide
$detail = $controller->show(1, $admin);
verifier('C03', "show(1) retourne le ticket « Écran noir »", $detail['success'] === true && $detail['ticket']['title'] === 'Écran noir');

// C04 : détail avec un identifiant inexistant, erreur propre et non plantage
$missing = $controller->show(999, $admin);
verifier('C04', "show(999) retourne une erreur compréhensible", $missing['success'] === false && $missing['error'] === 'Ticket introuvable : identifiant 999.');

// C05 : création depuis le contrôleur
$created = $controller->create(['title' => 'Imprimante', 'description' => 'Bourrage papier.'], $alice);
verifier('C05', "create() crée le ticket 3 au statut « ouvert »", $created['success'] === true && $created['ticket']['id'] === 3 && $created['ticket']['status'] === TicketStatus::OPEN->value);

// C06 : fermeture depuis le contrôleur
$closed = $controller->close(1, $admin);
verifier('C06', "close(1) ferme le ticket", $closed['success'] === true && $closed['ticket']['status'] === TicketStatus::CLOSED->value);

// C07 : les règles métier du service restent appliquées
$invalid = $controller->create(['title' => '   ', 'description' => 'Sans titre'], $alice);
verifier('C07', "create() sans titre est refusé par le service", $invalid['success'] === false && str_contains($invalid['error'], 'titre'));

$closedTwice = $controller->close(1, $admin);
verifier('C07b', "une seconde fermeture est refusée par le service", $closedTwice['success'] === false && str_contains($closedTwice['error'], 'déjà fermé'));

verifier('C08', "les créations refusées n'ont rien ajouté", count($controller->index($admin)['tickets']) === 3);

// C09 et C10 : affectation (défi 3), le contrôleur délègue la vérification du rôle au service
$karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');
$assigned = $controller->assign(2, $karim, $admin);
verifier('C09', "assign(2, Karim) affecte le ticket et le passe en cours", $assigned['success'] === true && $assigned['ticket']['technician'] === 'Karim Dupont' && $assigned['ticket']['status'] === TicketStatus::IN_PROGRESS->value);

$refused = $controller->assign(3, $alice, $admin);
verifier('C10', "assign(3, Alice) est refusé : Alice n'est pas technicienne", $refused['success'] === false && str_contains($refused['error'], 'technicien'));

bilanDesTests();

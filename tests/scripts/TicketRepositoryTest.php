<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Entities\Client;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Repositories\InMemoryTicketRepository;
use App\Repositories\TicketRepositoryInterface;

echo "=== Jour 3, activité 2 : repository en mémoire ===" . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
$repository = new InMemoryTicketRepository();

verifier('P00', "le repository respecte le contrat TicketRepositoryInterface", $repository instanceof TicketRepositoryInterface);

// P01 : enregistrer un premier ticket
$ticket1 = $repository->save(new Ticket(null, "Ordinateur ne démarre plus", "Écran noir.", "haute", TicketStatus::OPEN, $alice));
verifier('P01', "le premier ticket reçoit l'identifiant 1", $ticket1->getId() === 1);

// P02 : il est présent dans le repository
verifier('P02', "findById(1) retourne ce ticket", $repository->findById(1) === $ticket1);

// P03 et P04 : deux autres tickets, findAll() en retourne trois
$repository->save(new Ticket(null, "Problème de connexion réseau", "Pas d'accès.", "normale", TicketStatus::OPEN, $alice));
$repository->save(new Ticket(null, "Installation d'un logiciel", "VS Code.", "basse", TicketStatus::IN_PROGRESS, $alice));
verifier('P03', "les trois tickets sont numérotés 1, 2, 3", array_map(fn (Ticket $t) => $t->getId(), $repository->findAll()) === [1, 2, 3]);
verifier('P04', "findAll() retourne trois éléments", count($repository->findAll()) === 3);
verifier('P04b', "findById(2) retourne « Problème de connexion réseau »", $repository->findById(2)->getTitle() === "Problème de connexion réseau");

// P05 : identifiant inexistant
verifier('P05', "findById(999) retourne null", $repository->findById(999) === null);

// P06 et P07 : supprimer un ticket existant, il disparaît de la liste
verifier('P06', "delete(2) retourne true", $repository->delete(2) === true);
$remainingIds = array_map(fn (Ticket $t) => $t->getId(), $repository->findAll());
verifier('P07', "le ticket 2 n'apparaît plus dans findAll()", $remainingIds === [1, 3] && $repository->findById(2) === null);

// P08 : supprimer un identifiant inexistant
verifier('P08', "delete(999) retourne false", $repository->delete(999) === false);

// P09 : après une suppression, un nouveau ticket ne réutilise pas un ancien numéro
$ticket4 = $repository->save(new Ticket(null, "Imprimante hors service", "Bourrage papier.", "normale", TicketStatus::OPEN, $alice));
verifier('P09', "un nouveau ticket reçoit l'identifiant 4, pas 2", $ticket4->getId() === 4);

// P10 : enregistrer de nouveau un ticket existant le met à jour sans le dupliquer
$ticket1->changePriority('critique');
$repository->save($ticket1);
verifier('P10', "un second save() du même ticket ne crée pas de doublon", count($repository->findAll()) === 3);

// P11 : un identifiant ne peut pas être changé une fois attribué
try {
    $ticket1->setId(50);
    verifier('P11', "un ticket ne peut pas changer d'identifiant", false);
} catch (LogicException $e) {
    verifier('P11', "un ticket ne peut pas changer d'identifiant (" . $e->getMessage() . ")", true);
}

bilanDesTests();

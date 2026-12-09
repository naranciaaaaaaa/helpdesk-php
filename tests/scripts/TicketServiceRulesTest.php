<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Entities\Client;
use App\Entities\TicketStatus;
use App\Exceptions\InvalidTicketException;
use App\Exceptions\TicketAlreadyClosedException;
use App\Exceptions\TicketNotFoundException;
use App\Repositories\InMemoryTicketRepository;
use App\Services\TicketService;

echo "=== Jour 3, activité 3 : règles métier du service ===" . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
$repository = new InMemoryTicketRepository();
$service = new TicketService($repository);

// S01 et S02 : création valide, ticket enregistré
$ticket = $service->createTicket('Ordinateur en panne', 'Le poste ne démarre plus.', $alice);
verifier('S01', "un ticket valide est créé avec le statut « ouvert »", $ticket->getStatus() === TicketStatus::OPEN);
verifier('S01b', "le ticket est associé à son demandeur", $ticket->getCreator() === $alice);
verifier('S02', "le ticket est enregistré dans le repository", $repository->findById($ticket->getId()) === $ticket);

// S03 et S04 : titre vide refusé, rien n'est enregistré
try {
    $service->createTicket('   ', 'Description', $alice);
    verifier('S04', "un titre vide est refusé", false);
} catch (InvalidTicketException $e) {
    verifier('S04', "un titre vide est refusé (" . $e->getMessage() . ")", true);
}
verifier('S04b', "le ticket refusé n'a pas été enregistré", count($service->getAllTickets()) === 1);

// Description vide refusée (règle 1)
try {
    $service->createTicket('Imprimante', '', $alice);
    verifier('S04c', "une description vide est refusée", false);
} catch (InvalidTicketException $e) {
    verifier('S04c', "une description vide est refusée (" . $e->getMessage() . ")", true);
}

// S05 et S06 : fermer un ticket ouvert
$service->closeTicket($ticket->getId());
verifier('S06', "après closeTicket(), le statut est « ferme »", $service->getTicket($ticket->getId())->getStatus() === TicketStatus::CLOSED);

// S07 et S08 : seconde fermeture refusée
try {
    $service->closeTicket($ticket->getId());
    verifier('S08', "une seconde fermeture est refusée", false);
} catch (TicketAlreadyClosedException $e) {
    verifier('S08', "une seconde fermeture est refusée (" . $e->getMessage() . ")", true);
}

// S09 et S10 : ticket inexistant, erreur compréhensible
try {
    $service->getTicket(999);
    verifier('S10', "un ticket inexistant est signalé", false);
} catch (TicketNotFoundException $e) {
    verifier('S10', "un ticket inexistant est signalé (" . $e->getMessage() . ")", str_contains($e->getMessage(), '999'));
}

// Règle 4 : suppression
$service->deleteTicket($ticket->getId());
verifier('S11', "deleteTicket() supprime le ticket", $service->getAllTickets() === []);
try {
    $service->deleteTicket(999);
    verifier('S12', "la suppression d'un ticket inexistant est signalée", false);
} catch (TicketNotFoundException $e) {
    verifier('S12', "la suppression d'un ticket inexistant est signalée (" . $e->getMessage() . ")", true);
}

bilanDesTests();

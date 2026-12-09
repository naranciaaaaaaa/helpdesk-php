<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Entities\Client;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Exceptions\TicketAlreadyClosedException;
use App\Exceptions\TicketNotFoundException;
use App\Repositories\ArrayTicketRepository;
use App\Repositories\InMemoryTicketRepository;
use App\Repositories\TicketRepositoryInterface;
use App\Services\TicketService;

echo "=== Jour 3, défi 1 : injection de dépendances ===" . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');

// Les mêmes vérifications, quel que soit le repository injecté dans le service
function checkService(string $prefix, TicketRepositoryInterface $repository, Client $requester): void
{
    $service = new TicketService($repository);
    $countBefore = count($service->getAllTickets());

    $ticket = $service->createTicket('Écran noir', 'Le poste ne démarre plus.', $requester);
    verifier($prefix . '1', "createTicket() enregistre le ticket", $service->getTicket($ticket->getId()) === $ticket);
    verifier($prefix . '2', "getAllTickets() compte un ticket de plus", count($service->getAllTickets()) === $countBefore + 1);

    $service->closeTicket($ticket->getId());
    verifier($prefix . '3', "closeTicket() ferme le ticket", $ticket->getStatus() === TicketStatus::CLOSED);

    try {
        $service->closeTicket($ticket->getId());
        verifier($prefix . '4', "une seconde fermeture est refusée", false);
    } catch (TicketAlreadyClosedException $e) {
        verifier($prefix . '4', "une seconde fermeture est refusée", true);
    }

    try {
        $service->getTicket(999);
        verifier($prefix . '5', "un ticket inexistant est signalé", false);
    } catch (TicketNotFoundException $e) {
        verifier($prefix . '5', "un ticket inexistant est signalé", true);
    }

    $service->deleteTicket($ticket->getId());
    verifier($prefix . '6', "deleteTicket() le supprime", count($service->getAllTickets()) === $countBefore);
}

// D1 à D6 : service avec le repository initial
echo PHP_EOL . "Avec InMemoryTicketRepository :" . PHP_EOL;
checkService('DM', new InMemoryTicketRepository(), $alice);

// D1 à D6 : mêmes tests, service avec la seconde implémentation, déjà remplie
echo PHP_EOL . "Avec ArrayTicketRepository (deux tickets au départ) :" . PHP_EOL;
$arrayRepository = new ArrayTicketRepository([
    new Ticket(null, 'Imprimante hors service', 'Bourrage papier.', 'normale', TicketStatus::OPEN, $alice),
    new Ticket(null, 'Accès VPN refusé', 'Connexion refusée.', 'haute', TicketStatus::OPEN, $alice),
]);
verifier('DA0', "les deux tickets fournis au constructeur sont présents et numérotés 1 et 2", array_map(fn (Ticket $t) => $t->getId(), $arrayRepository->findAll()) === [1, 2]);
checkService('DA', $arrayRepository, $alice);
verifier('DA7', "le ticket créé puis supprimé (n°3) a disparu, les deux tickets de départ restent", $arrayRepository->findById(3) === null && array_map(fn (Ticket $t) => $t->getId(), $arrayRepository->findAll()) === [1, 2]);

// Le constructeur refuse ce qui n'est pas un Ticket
try {
    new ArrayTicketRepository(['pas un ticket']);
    verifier('DA8', "ArrayTicketRepository refuse un élément qui n'est pas un Ticket", false);
} catch (InvalidArgumentException $e) {
    verifier('DA8', "ArrayTicketRepository refuse un élément qui n'est pas un Ticket", true);
}

// Le service ne connaît que le contrat : aucune implémentation n'est nommée dans son code,
// c'est pourquoi il n'a pas eu besoin d'être modifié pour la seconde implémentation
echo PHP_EOL;
$serviceCode = file_get_contents(__DIR__ . '/../../src/Services/TicketService.php');
verifier('D98', "TicketService ne mentionne ni InMemoryTicketRepository ni ArrayTicketRepository", !str_contains($serviceCode, 'InMemoryTicketRepository') && !str_contains($serviceCode, 'ArrayTicketRepository'));
verifier('D99', "TicketService n'instancie pas lui-même son repository", preg_match('/new\s+\w*Repository/', $serviceCode) === 0);

bilanDesTests();

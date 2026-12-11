<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Controllers\TicketController;
use App\Entities\Client;
use App\Exceptions\HelpdeskException;
use App\Exceptions\InvalidTicketException;
use App\Exceptions\TicketNotFoundException;
use App\Repositories\InMemoryTicketRepository;
use App\Services\TicketService;

echo "=== Jour 3, activité 7 : exceptions personnalisées ===" . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
$service = new TicketService(new InMemoryTicketRepository());
$controller = new TicketController($service);
$ticket = $service->createTicket('Écran noir', 'Le poste ne démarre plus.', $alice);

// E01 : consulter un ticket existant ne déclenche rien
verifier('E01', "un ticket existant est retourné sans exception", $service->getTicket($ticket->getId()) === $ticket);

// E02 à E04 : ticket inexistant
try {
    $service->getTicket(999);
    verifier('E02', "consulter le ticket 999 déclenche une exception", false);
} catch (TicketNotFoundException $e) {
    verifier('E02', "consulter le ticket 999 déclenche une exception", true);
    verifier('E03', "c'est bien une TicketNotFoundException, qui hérite de RuntimeException", $e instanceof RuntimeException);
    verifier('E04', "le message est « Ticket introuvable : identifiant 999. »", $e->getMessage() === 'Ticket introuvable : identifiant 999.');
    verifier('E04b', "l'identifiant recherché est aussi disponible avec getTicketId()", $e->getTicketId() === 999);
}

// E05 : l'erreur gérée n'interrompt pas l'application
$response = $controller->show(999, $alice);
verifier('E05', "le contrôleur répond proprement au lieu de planter", $response === ['success' => false, 'error' => 'Ticket introuvable : identifiant 999.', 'code' => 404]);
echo "         (si l'application avait planté, cette ligne ne s'afficherait pas)" . PHP_EOL;

// E06 : erreur métier ou erreur de programmation
verifier('E06', "toutes les erreurs métier héritent de HelpdeskException", is_subclass_of(TicketNotFoundException::class, HelpdeskException::class) && is_subclass_of(InvalidTicketException::class, HelpdeskException::class));
try {
    $controller->show('abc', $alice);
    verifier('E07', "une erreur de programmation n'est pas cachée par le contrôleur", false);
} catch (TypeError $e) {
    verifier('E07', "une erreur de programmation (TypeError) n'est pas cachée par le contrôleur", true);
}

// E08 : une priorité inconnue devient une erreur métier, sans perdre sa cause
try {
    $service->createTicket('Imprimante', 'Bourrage papier.', $alice, 'urgente++');
    verifier('E08', "une priorité inconnue est refusée", false);
} catch (InvalidTicketException $e) {
    verifier('E08', "une priorité inconnue est refusée (" . $e->getMessage() . ")", $e->getPrevious() instanceof InvalidArgumentException);
}

bilanDesTests();

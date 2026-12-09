<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Entities\Client;
use App\Exceptions\HelpdeskException;
use App\Repositories\InMemoryTicketRepository;
use App\Services\TicketService;

echo "===== Démonstration du service métier =====" . PHP_EOL . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
$ticketService = new TicketService(new InMemoryTicketRepository());

$ticket = $ticketService->createTicket(
    'Ordinateur en panne',
    'Le poste ne démarre plus.',
    $alice
);
echo "Ticket créé : #" . $ticket->getId() . " " . $ticket->getTitle() . " (" . $ticket->getStatus()->value . ")" . PHP_EOL;

$ticketService->closeTicket($ticket->getId());
echo "Après closeTicket() : " . $ticketService->getTicket($ticket->getId())->getStatus()->value . PHP_EOL;

// Les règles métier refusent les opérations invalides
$attempts = [
    'Titre vide'           => fn () => $ticketService->createTicket('   ', 'Description', $alice),
    'Description vide'     => fn () => $ticketService->createTicket('Imprimante', '', $alice),
    'Seconde fermeture'    => fn () => $ticketService->closeTicket($ticket->getId()),
    'Ticket inexistant'    => fn () => $ticketService->getTicket(999),
    'Suppression inconnue' => fn () => $ticketService->deleteTicket(999),
];

echo PHP_EOL . "Opérations refusées par le service :" . PHP_EOL;
foreach ($attempts as $label => $attempt) {
    try {
        $attempt();
        echo "  " . $label . " : acceptée (anormal)" . PHP_EOL;
    } catch (HelpdeskException $e) {
        echo "  " . $label . " : " . $e->getMessage() . PHP_EOL;
    }
}

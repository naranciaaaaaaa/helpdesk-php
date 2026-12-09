<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Entities\Client;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Repositories\InMemoryTicketRepository;

echo "===== Démonstration du repository en mémoire =====" . PHP_EOL . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
$repository = new InMemoryTicketRepository();

// Les tickets sont créés sans identifiant (null) : le repository les numérote
$repository->save(new Ticket(null, "Ordinateur ne démarre plus", "Écran noir au démarrage.", "haute", TicketStatus::OPEN, $alice));
$repository->save(new Ticket(null, "Problème de connexion réseau", "Le câble est branché mais pas d'accès.", "normale", TicketStatus::OPEN, $alice));
$repository->save(new Ticket(null, "Installation d'un logiciel", "Besoin de VS Code sur le poste 4.", "basse", TicketStatus::IN_PROGRESS, $alice));

echo "findAll() après trois enregistrements :" . PHP_EOL;
foreach ($repository->findAll() as $ticket) {
    echo "  #" . $ticket->getId() . " " . $ticket->getTitle() . " (" . $ticket->getStatus()->value . ")" . PHP_EOL;
}

echo PHP_EOL . "findById(2) : " . $repository->findById(2)->getTitle() . PHP_EOL;

$found = $repository->findById(999);
echo "findById(999) : " . ($found === null ? "null (ticket inexistant)" : $found->getTitle()) . PHP_EOL;

echo PHP_EOL . "delete(2) : " . var_export($repository->delete(2), true) . PHP_EOL;
echo "delete(999) : " . var_export($repository->delete(999), true) . PHP_EOL;

echo PHP_EOL . "findAll() après suppression :" . PHP_EOL;
foreach ($repository->findAll() as $ticket) {
    echo "  #" . $ticket->getId() . " " . $ticket->getTitle() . " (" . $ticket->getStatus()->value . ")" . PHP_EOL;
}

<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Entities\Client;
use App\Entities\Ticket;
use App\Entities\TicketStatus;

echo "Bienvenue dans le projet Helpdesk !" . PHP_EOL . PHP_EOL;

// 0. L'utilisatrice qui signale les problèmes
$alice = new Client(1, 'Alice Martin', 'alice@example.com');

// 1. Création des trois tickets de démonstration
$ticket1 = new Ticket(
    1,
    "Ordinateur ne démarre plus",
    "Le poste reste sur un écran noir au démarrage.",
    "haute",
    TicketStatus::OPEN,
    $alice
);

$ticket2 = new Ticket(
    2,
    "Problème de connexion Wi-Fi",
    "Le réseau Wi-Fi se coupe toutes les dix minutes.",
    "normale",
    TicketStatus::OPEN,
    $alice
);

$ticket3 = new Ticket(
    3,
    "Accès à la messagerie impossible",
    "Le mot de passe est refusé depuis ce matin.",
    "critique",
    TicketStatus::OPEN,
    $alice
);

$tickets = [$ticket1, $ticket2, $ticket3];

// 2. Affichage de l'état initial
echo "===== État initial =====" . PHP_EOL;
foreach ($tickets as $ticket) {
    $ticket->display();
}

// 3. Modifications, toujours par les méthodes publiques
echo PHP_EOL . "===== Modifications =====" . PHP_EOL;

$ticket2->changePriority("haute");
echo "Ticket 2 : priorité passée à « haute »" . PHP_EOL;

$ticket1->changeTitle("Ordinateur bloqué sur écran noir");
echo "Ticket 1 : titre modifié" . PHP_EOL;

$ticket3->close();
echo "Ticket 3 : fermé" . PHP_EOL;

// 4. Une valeur invalide n'est pas enregistrée
try {
    $ticket2->changePriority("urgente++");
} catch (InvalidArgumentException $e) {
    echo "Ticket 2 : priorité « urgente++ » refusée (" . $e->getMessage() . ")" . PHP_EOL;
}

// 5. Affichage de l'état final
echo PHP_EOL . "===== État final =====" . PHP_EOL;
foreach ($tickets as $ticket) {
    $ticket->display();
}

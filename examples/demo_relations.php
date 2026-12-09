<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Entities\Client;
use App\Entities\Comment;
use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;

echo "===== Démonstration des relations entre objets =====" . PHP_EOL . PHP_EOL;

// 1. Un utilisateur
$alice = new Client(1, 'Alice Martin', 'alice@example.com');

// 2. Un technicien
$karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Support utilisateur');

// 3. Un ticket qui appartient à l'utilisateur
$ticket = new Ticket(
    12,
    "Connexion impossible",
    "Le mot de passe est refusé depuis ce matin.",
    "haute",
    TicketStatus::OPEN,
    $alice
);

echo "Ticket créé, pas encore affecté :" . PHP_EOL;
$ticket->display();

// 4. Affectation au technicien
$ticket->assignTo($karim);
$ticket->start();

// 5. Deux commentaires
$comment1 = new Comment(1, $ticket, $karim, "Pouvez-vous essayer de réinitialiser votre mot de passe ?");
$comment2 = new Comment(2, $ticket, $alice, "C'est fait, ça fonctionne de nouveau. Merci !");

// 6. Association des commentaires au ticket
$ticket->addComment($comment1);
$ticket->addComment($comment2);

// 7. Affichage complet
echo PHP_EOL . "Ticket après affectation et échanges :" . PHP_EOL;
$ticket->display();

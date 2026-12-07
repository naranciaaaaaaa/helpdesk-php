<?php

require_once __DIR__ . '/../src/Ticket.php';

$ticket1 = new Ticket(
    1,
    "Ordinateur ne démarre plus",
    "Le poste du bureau 12 reste sur un écran noir.",
    "haute",
    "ouvert"
);

$ticket2 = new Ticket(
    2,
    "Impossible d'accéder à la messagerie",
    "Le mot de passe est refusé depuis ce matin.",
    "normale",
    "ouvert"
);

echo "Ticket " . $ticket1->id . " : " . $ticket1->title . PHP_EOL;
echo "Ticket " . $ticket2->id . " : " . $ticket2->title . PHP_EOL;

// Modifier un objet ne modifie pas l'autre
$ticket1->title = "Ordinateur réparé";
echo PHP_EOL . "Après modification du ticket 1 :" . PHP_EOL;
echo "Ticket 1 : " . $ticket1->title . PHP_EOL;
echo "Ticket 2 : " . $ticket2->title . PHP_EOL;

<?php

require_once __DIR__ . '/../src/Ticket.php';

echo "=== Activité 2 : deux tickets indépendants ===" . PHP_EOL;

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

echo PHP_EOL . "=== Activité 3 : méthodes métier ===" . PHP_EOL;

$ticket = new Ticket(
    3,
    "Problème imprimante",
    "L'imprimante du 2e étage n'imprime plus.",
    "normale",
    "ouvert"
);

echo "Avant :" . PHP_EOL;
$ticket->display();

$ticket->changeTitle("Imprimante hors service");
$ticket->changePriority("haute");
$ticket->close();

echo PHP_EOL . "Après :" . PHP_EOL;
$ticket->display();

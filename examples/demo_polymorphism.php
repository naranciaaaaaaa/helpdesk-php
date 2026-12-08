<?php

require_once __DIR__ . '/../src/bootstrap.php';

echo "===== Démonstration du polymorphisme =====" . PHP_EOL . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
$karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');

$ticket = new Ticket(12, "Connexion impossible", "Le mot de passe est refusé.", "haute", "ouvert", $alice);
$comment = new Comment(1, $ticket, $karim, "Je regarde ça dans la matinée.");
$ticket->addComment($comment);

// La même fonction reçoit un Ticket, puis un Comment
echo "Appel avec un ticket :" . PHP_EOL;
displayNotification($ticket);

echo PHP_EOL . "Appel avec un commentaire :" . PHP_EOL;
displayNotification($comment);

// Une collection d'objets différents, parcourue sans aucun test sur leur classe
$ticket->assignTo($karim);
$ticket->changeStatus('en_cours');
$ticket2 = new Ticket(13, "Imprimante hors service", "Bourrage papier permanent.", "normale", "ferme", $alice);

$items = [
    $ticket,
    $comment,
    $ticket2,
];

echo PHP_EOL . "Toutes les notifications :" . PHP_EOL;
foreach ($items as $item) {
    displayNotification($item);
}

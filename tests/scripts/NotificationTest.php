<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Entities\Client;
use App\Entities\Comment;
use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Interfaces\NotifiableInterface;
use App\Services\NotificationService;

$notifier = new NotificationService();

echo "=== Jour 2, activité 3 : interface et polymorphisme ===" . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
$karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');
$ticket = new Ticket(12, "Connexion impossible", "Mot de passe refusé.", "haute", TicketStatus::OPEN, $alice);
$comment = new Comment(1, $ticket, $karim, "Je regarde ça.");

// N01 et N02 : les deux classes respectent le contrat
verifier('N01', "Ticket implémente NotifiableInterface", $ticket instanceof NotifiableInterface);
verifier('N02', "Comment implémente NotifiableInterface", $comment instanceof NotifiableInterface);

// N03 : les deux classes retournent un message non vide
$ticketMessage = $ticket->getNotificationMessage();
$commentMessage = $comment->getNotificationMessage();
verifier('N03', "les deux classes retournent un message", $ticketMessage !== '' && $commentMessage !== '');

// N04 : le message du ticket contient l'identifiant, le titre et l'état
verifier('N04', "message du ticket : « " . $ticketMessage . " »",
    $ticketMessage === 'Le ticket #12 "Connexion impossible" est actuellement ouvert.');

// N05 : le message suit l'état du ticket
$ticket->close();
verifier('N05', "le message change quand le ticket est fermé", str_contains($ticket->getNotificationMessage(), 'fermé'));

// N06 : le message du commentaire cite le ticket concerné
verifier('N06', "message du commentaire : « " . $commentMessage . " »", str_contains($commentMessage, '#12'));

// N07 et N08 : la fonction fonctionne avec un ticket, puis avec un commentaire
ob_start();
$notifier->displayNotification($ticket);
$output = ob_get_clean();
verifier('N07', "displayNotification() avec un ticket", trim($output) === $ticket->getNotificationMessage());

ob_start();
$notifier->displayNotification($comment);
$output = ob_get_clean();
verifier('N08', "displayNotification() avec un commentaire", trim($output) === $commentMessage);

// N09 : parcours d'une collection de plusieurs objets notifiables
$items = [$ticket, $comment, new Comment(2, $ticket, $alice, "Merci !")];
ob_start();
foreach ($items as $item) {
    $notifier->displayNotification($item);
}
$lines = explode(PHP_EOL, trim(ob_get_clean()));
verifier('N09', "une collection de 3 objets donne 3 notifications", count($lines) === 3);

// N10 : la fonction refuse un objet qui ne respecte pas le contrat
try {
    $notifier->displayNotification($alice);
    verifier('N10', "un objet non notifiable est refusé", false);
} catch (TypeError $e) {
    verifier('N10', "un objet non notifiable est refusé (TypeError)", true);
}

bilanDesTests();

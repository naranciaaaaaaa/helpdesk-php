<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Entities\Client;
use App\Entities\Comment;
use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');

echo "=== Activité 2 : deux tickets indépendants ===" . PHP_EOL;

// T01 : instancier un ticket
$ticket1 = new Ticket(
    1,
    "Ordinateur ne démarre plus",
    "Le poste du bureau 12 reste sur un écran noir.",
    "haute",
    TicketStatus::OPEN,
    $alice
);
echo "T01 OK : le ticket " . $ticket1->getId() . " est créé" . PHP_EOL;

// T02 : deux tickets aux informations indépendantes
$ticket2 = new Ticket(
    2,
    "Impossible d'accéder à la messagerie",
    "Le mot de passe est refusé depuis ce matin.",
    "normale",
    TicketStatus::OPEN,
    $alice
);

$ticket1->changeTitle("Ordinateur ne démarre plus (bureau 12)");

echo "T02 OK : ticket 1 = " . $ticket1->getTitle() . PHP_EOL;
echo "         ticket 2 = " . $ticket2->getTitle() . " (inchangé)" . PHP_EOL;

echo PHP_EOL . "=== Activité 3 : méthodes métier ===" . PHP_EOL;

$ticket = new Ticket(
    3,
    "Problème imprimante",
    "L'imprimante du 2e étage n'imprime plus.",
    "normale",
    TicketStatus::OPEN,
    $alice
);

echo "Avant :" . PHP_EOL;
$ticket->display();

$ticket->changeTitle("Imprimante hors service");
$ticket->changePriority("haute");
$ticket->close();

echo "Après :" . PHP_EOL;
$ticket->display();

echo PHP_EOL . "=== Activité 4 : encapsulation et règles métier ===" . PHP_EOL;

// T03 : lire le titre avec getTitle()
echo "T03 OK : getTitle() retourne « " . $ticket->getTitle() . " »" . PHP_EOL;

// T04 : modifier le titre avec une valeur valide
$ticket->changeTitle("Imprimante 2e étage hors service");
echo "T04 OK : nouveau titre « " . $ticket->getTitle() . " »" . PHP_EOL;

// T07 : titre vide (ou seulement des espaces)
try {
    $ticket->changeTitle("   ");
    echo "T07 ÉCHEC : le titre vide a été accepté" . PHP_EOL;
} catch (InvalidArgumentException $e) {
    echo "T07 OK : exception déclenchée (" . $e->getMessage() . ")" . PHP_EOL;
}

// T06 : priorité inconnue
try {
    $ticket->changePriority("urgente++");
    echo "T06 ÉCHEC : la priorité urgente++ a été acceptée" . PHP_EOL;
} catch (InvalidArgumentException $e) {
    echo "T06 OK : exception déclenchée (" . $e->getMessage() . ")" . PHP_EOL;
}
echo "         la priorité est restée « " . $ticket->getPriority() . " »" . PHP_EOL;

// T05 : priorité autorisée
$ticket->changePriority("critique");
echo "T05 OK : priorité « " . $ticket->getPriority() . " » acceptée" . PHP_EOL;

// T08 : fermer un ticket
$ticket2->close();
echo "T08 OK : le ticket 2 est à l'état « " . $ticket2->getStatus()->value . " »" . PHP_EOL;

// T09 : accès direct à une propriété privée
try {
    $ticket->title = "Titre modifié en douce";
    echo "T09 ÉCHEC : la propriété privée a été modifiée" . PHP_EOL;
} catch (Error $e) {
    echo "T09 OK : PHP refuse l'accès (" . $e->getMessage() . ")" . PHP_EOL;
}

// Bonus : un état inconnu est refusé dès la création (depuis le jour 3, le statut est une enum)
try {
    new Ticket(4, "Test", "Test", "normale", "archive", $alice);
    echo "ÉCHEC : l'état archive a été accepté" . PHP_EOL;
} catch (TypeError $e) {
    echo "OK : état inconnu refusé à la création, seul un TicketStatus est accepté" . PHP_EOL;
}

echo PHP_EOL . "=== Jour 2, activité 1 : relations entre objets ===" . PHP_EOL;

$karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Support utilisateur');
$ticketRelations = new Ticket(12, "Connexion impossible", "Mot de passe refusé.", "haute", TicketStatus::OPEN, $alice);

// R01 : le créateur est bien l'utilisateur attendu (même objet)
verifier('R01', "le créateur du ticket est Alice", $ticketRelations->getCreator() === $alice);

// R02 : un ticket sans affectation retourne null
verifier('R02', "un ticket non affecté n'a pas de technicien (null)", $ticketRelations->getAssignedTechnician() === null);

// R03 : le technicien affecté est bien celui sélectionné
$ticketRelations->assignTo($karim);
verifier('R03', "le technicien affecté est Karim", $ticketRelations->getAssignedTechnician() === $karim);

// R04 : unassign() retire l'affectation
$ticketRelations->unassign();
verifier('R04', "après unassign(), plus de technicien", $ticketRelations->getAssignedTechnician() === null);

// R05 : deux commentaires peuvent être ajoutés
$comment1 = new Comment(1, $ticketRelations, $karim, "Pouvez-vous redémarrer le poste ?");
$comment2 = new Comment(2, $ticketRelations, $alice, "C'est fait, merci.");
$ticketRelations->addComment($comment1);
$ticketRelations->addComment($comment2);
verifier('R05', "le ticket contient 2 commentaires", count($ticketRelations->getComments()) === 2);

// R06 : les commentaires récupérés sont ceux ajoutés, dans l'ordre
$comments = $ticketRelations->getComments();
verifier('R06', "les commentaires récupérés sont les bons, dans l'ordre", $comments[0] === $comment1 && $comments[1] === $comment2);

// R07 : un nouveau ticket démarre avec une collection vide
$ticketVide = new Ticket(13, "Écran qui clignote", "Écran du poste 4.", "basse", TicketStatus::OPEN, $alice);
verifier('R07', "un nouveau ticket n'a aucun commentaire", $ticketVide->getComments() === []);

// R08 : un commentaire d'un autre ticket est refusé
try {
    $ticketVide->addComment($comment1);
    verifier('R08', "un commentaire d'un autre ticket est refusé", false);
} catch (InvalidArgumentException $e) {
    verifier('R08', "un commentaire d'un autre ticket est refusé (" . $e->getMessage() . ")", true);
}

bilanDesTests();

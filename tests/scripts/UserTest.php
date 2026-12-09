<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Entities\Client;
use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Entities\User;

echo "=== Jour 2, activité 2 : héritage et classe abstraite ===" . PHP_EOL;

$client = new Client(1, 'Alice Martin', 'alice@example.com');
$technician = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');

// U01 : impossible d'instancier directement la classe abstraite User
try {
    new User(3, 'Personne', 'personne@example.com');
    verifier('U01', "new User(...) est refusé", false);
} catch (Error $e) {
    verifier('U01', "new User(...) est refusé (" . $e->getMessage() . ")", true);
}

// U02 : un client possède un nom et un e-mail
verifier('U02', "le client a un nom et un e-mail", $client->getName() === 'Alice Martin' && $client->getEmail() === 'alice@example.com');

// U03 : un technicien possède un nom et un e-mail
verifier('U03', "le technicien a un nom et un e-mail", $technician->getName() === 'Karim Dupont' && $technician->getEmail() === 'karim@example.com');

// U04 : rôle du client
verifier('U04', "le rôle du client est « Client »", $client->getRole() === 'Client');

// U05 : rôle du technicien
verifier('U05', "le rôle du technicien est « Technicien »", $technician->getRole() === 'Technicien');

// U06 : spécialité du technicien
verifier('U06', "la spécialité du technicien est « Réseau »", $technician->getSpeciality() === 'Réseau');

// U07 : les deux objets sont compatibles avec le type User
verifier('U07', "le client et le technicien sont des User", $client instanceof User && $technician instanceof User);

// U08 : getDisplayName() utilise le rôle propre à chaque classe
verifier('U08', "getDisplayName() du client", $client->getDisplayName() === 'Alice Martin (Client)');
verifier('U09', "getDisplayName() du technicien, redéfinie avec la spécialité", $technician->getDisplayName() === 'Karim Dupont (Technicien) - Réseau');

// U10 : la règle sur l'e-mail, héritée de User, s'applique aux enfants
try {
    new Client(4, 'Test', 'pas-un-email');
    verifier('U10', "un e-mail mal formé est refusé", false);
} catch (InvalidArgumentException $e) {
    verifier('U10', "un e-mail mal formé est refusé (" . $e->getMessage() . ")", true);
}

// U11 : un ticket ne peut être affecté qu'à un technicien
$ticket = new Ticket(1, "Test", "Test", "normale", TicketStatus::OPEN, $client);
try {
    $ticket->assignTo($client);
    verifier('U11', "un client ne peut pas être affecté à un ticket", false);
} catch (TypeError $e) {
    verifier('U11', "un client ne peut pas être affecté à un ticket (TypeError)", true);
}

bilanDesTests();

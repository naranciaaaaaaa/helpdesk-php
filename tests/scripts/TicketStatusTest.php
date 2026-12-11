<?php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';

use App\Entities\Client;
use App\Entities\Ticket;
use App\Entities\TicketStatus;

echo "=== Jour 3, activité 8 : enum des statuts ===" . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');

// ST01 : créer un ticket ouvert
$ticket = new Ticket(null, "Écran noir", "Le poste ne démarre plus.", "high", TicketStatus::OPEN, $alice);
verifier('ST01', "le ticket démarre au statut OPEN", $ticket->getStatus() === TicketStatus::OPEN);

// ST02 : le faire évoluer vers en cours
$ticket->start();
verifier('ST02', "start() le passe au statut IN_PROGRESS", $ticket->getStatus() === TicketStatus::IN_PROGRESS);

// ST03 : le fermer
$ticket->close();
verifier('ST03', "close() le passe au statut CLOSED", $ticket->getStatus() === TicketStatus::CLOSED && $ticket->isClosed());

// ST04 : valeur de chaque statut
verifier('ST04', "les valeurs sont open, in_progress, waiting et closed", array_map(fn (TicketStatus $s) => $s->value, TicketStatus::cases()) === ['open', 'in_progress', 'waiting', 'closed']);
verifier('ST04b', "il existe exactement quatre statuts", count(TicketStatus::cases()) === 4);
verifier('ST04c', "TicketStatus::from('in_progress') retrouve IN_PROGRESS", TicketStatus::from('in_progress') === TicketStatus::IN_PROGRESS);

// ST05 : un statut non défini ne peut pas devenir une valeur de l'enum
foreach (['Open', 'ouvert', 'in-progress', 'archive'] as $wrongValue) {
    try {
        TicketStatus::from($wrongValue);
        verifier('ST05', "« " . $wrongValue . " » est refusé", false);
    } catch (ValueError $e) {
        verifier('ST05', "« " . $wrongValue . " » est refusé par TicketStatus::from()", true);
    }
}
verifier('ST05b', "tryFrom('archive') retourne null au lieu de planter", TicketStatus::tryFrom('archive') === null);

// ST06 : impossible d'affecter une chaîne comme statut
try {
    $ticket->changeStatus('open');
    verifier('ST06', "changeStatus('open') avec une chaîne est refusé", false);
} catch (TypeError $e) {
    verifier('ST06', "changeStatus('open') avec une chaîne est refusé (TypeError)", true);
}

// ST07 : le libellé lisible sert aux notifications
verifier('ST07', "le libellé de IN_PROGRESS est « en cours de traitement »", TicketStatus::IN_PROGRESS->label() === 'en cours de traitement');

bilanDesTests();

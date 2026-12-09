<?php

namespace App\Exceptions;

// Le ticket demandé n'existe pas.
// Hérite de RuntimeException par l'intermédiaire de HelpdeskException.
class TicketNotFoundException extends HelpdeskException
{
    public function __construct(
        private int $ticketId
    ) {
        parent::__construct('Ticket introuvable : identifiant ' . $ticketId . '.');
    }

    public function getTicketId(): int
    {
        return $this->ticketId;
    }
}

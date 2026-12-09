<?php

namespace App\Exceptions;

// On tente de fermer un ticket qui est déjà fermé
class TicketAlreadyClosedException extends HelpdeskException
{
    public function __construct(int $ticketId)
    {
        parent::__construct('Fermeture refusée : le ticket #' . $ticketId . ' est déjà fermé.');
    }
}

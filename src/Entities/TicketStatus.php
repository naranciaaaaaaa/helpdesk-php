<?php

namespace App\Entities;

// Les seuls statuts possibles d'un ticket, définis à un seul endroit.
// Impossible d'écrire « Ouvert », « open » ou « en-cours » par erreur :
// PHP n'accepte que TicketStatus::OPEN, TicketStatus::IN_PROGRESS ou TicketStatus::CLOSED.
enum TicketStatus: string
{
    case OPEN = 'ouvert';
    case IN_PROGRESS = 'en_cours';
    case CLOSED = 'ferme';

    // Libellé lisible, pour l'affichage et les notifications
    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'ouvert',
            self::IN_PROGRESS => 'en cours de traitement',
            self::CLOSED => 'fermé',
        };
    }
}

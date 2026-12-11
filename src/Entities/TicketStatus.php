<?php

namespace App\Entities;

// Les seuls statuts possibles d'un ticket, définis à un seul endroit.
// Les valeurs sont celles de la colonne « status » dans MySQL (jour 4) :
// le repository peut donc les enregistrer et les relire sans les traduire.
enum TicketStatus: string
{
    case OPEN = 'open';
    case IN_PROGRESS = 'in_progress';
    case WAITING = 'waiting';
    case CLOSED = 'closed';

    // Libellé lisible, pour l'affichage et les notifications
    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'ouvert',
            self::IN_PROGRESS => 'en cours de traitement',
            self::WAITING => 'en attente',
            self::CLOSED => 'fermé',
        };
    }
}

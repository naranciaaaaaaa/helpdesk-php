<?php

namespace App\Security;

use App\Entities\Admin;
use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\User;

// Qui a le droit de faire quoi sur un ticket. Toutes les règles de droits sont ici.
//
//   client         : voit ses propres tickets
//   technicien     : voit et traite les tickets qui lui sont affectés et ceux que personne n'a pris,
//                    voit aussi ceux qu'il a créés lui-même
//   administrateur : voit, traite et supprime tous les tickets
class TicketPolicy
{
    public function canView(User $user, Ticket $ticket): bool
    {
        // Comparaison des identifiants : ce ne sont pas forcément les mêmes objets en mémoire
        return $ticket->getCreator()->getId() === $user->getId()
            || $this->canManage($user, $ticket);
    }

    public function canManage(User $user, Ticket $ticket): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        if (!$user instanceof Technician) {
            return false;
        }

        $assigned = $ticket->getAssignedTechnician();

        return $assigned === null || $assigned->getId() === $user->getId();
    }

    public function canDelete(User $user, Ticket $ticket): bool
    {
        return $user instanceof Admin;
    }
}

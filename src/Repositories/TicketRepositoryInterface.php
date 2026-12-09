<?php

namespace App\Repositories;

use App\Entities\Ticket;

// Contrat d'accès aux tickets. Il ne dit pas OÙ les tickets sont rangés
// (tableau en mémoire aujourd'hui, MySQL demain), seulement CE QU'ON peut faire.
interface TicketRepositoryInterface
{
    // Enregistre le ticket et le retourne (avec son identifiant s'il n'en avait pas)
    public function save(Ticket $ticket): Ticket;

    // Retourne le ticket, ou null s'il n'existe pas
    public function findById(int $id): ?Ticket;

    /** @return Ticket[] */
    public function findAll(): array;

    // Retourne true si un ticket a été supprimé, false sinon
    public function delete(int $id): bool;
}

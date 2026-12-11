<?php

namespace App\Repositories;

use App\Entities\Ticket;

// Stockage temporaire : les tickets vivent dans un tableau PHP le temps du script.
// Aucune règle métier ici, uniquement ranger, retrouver et supprimer.
class InMemoryTicketRepository implements TicketRepositoryInterface
{
    /** @var array<int, Ticket> tickets rangés par identifiant */
    private array $tickets = [];

    private int $nextId = 1;

    public function save(Ticket $ticket): Ticket
    {
        // Ticket neuf : le repository lui donne le prochain numéro libre
        if ($ticket->getId() === null) {
            $ticket->setId($this->nextId);
        }

        $id = $ticket->getId();
        $this->tickets[$id] = $ticket;

        // Le prochain numéro reste toujours au-dessus du plus grand identifiant connu
        $this->nextId = max($this->nextId, $id + 1);

        return $ticket;
    }

    public function findById(int $id): ?Ticket
    {
        return $this->tickets[$id] ?? null;
    }

    public function findAll(): array
    {
        // array_values : on retourne une simple liste, sans les clés internes
        return array_values($this->tickets);
    }

    public function findByUserId(int $userId): array
    {
        return array_values(array_filter(
            $this->tickets,
            fn (Ticket $ticket) => $ticket->getCreator()->getId() === $userId
        ));
    }

    public function delete(int $id): bool
    {
        if (!isset($this->tickets[$id])) {
            return false;
        }

        unset($this->tickets[$id]);

        return true;
    }
}

<?php

namespace Tests\Fake;

use App\Entities\Ticket;
use App\Repositories\TicketRepositoryInterface;

// Faux repository réservé aux tests.
// Il respecte le contrat, mais on contrôle exactement son contenu au départ
// et il note chaque appel, pour vérifier ce que le service lui demande.
class FakeTicketRepository implements TicketRepositoryInterface
{
    /** @var array<int, Ticket> */
    private array $tickets = [];

    private int $nextId = 1;

    public int $saveCalls = 0;
    public int $deleteCalls = 0;

    // Prépare une situation de test : le ticket existe déjà avec cet identifiant
    public function withTicket(Ticket $ticket): self
    {
        $this->tickets[$ticket->getId()] = $ticket;
        $this->nextId = max($this->nextId, $ticket->getId() + 1);

        return $this;
    }

    public function save(Ticket $ticket): Ticket
    {
        $this->saveCalls++;

        if ($ticket->getId() === null) {
            $ticket->setId($this->nextId++);
        }

        $this->tickets[$ticket->getId()] = $ticket;

        return $ticket;
    }

    public function findById(int $id): ?Ticket
    {
        return $this->tickets[$id] ?? null;
    }

    public function findAll(): array
    {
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
        $this->deleteCalls++;

        if (!isset($this->tickets[$id])) {
            return false;
        }

        unset($this->tickets[$id]);

        return true;
    }
}

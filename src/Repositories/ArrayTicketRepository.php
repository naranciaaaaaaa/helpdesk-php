<?php

namespace App\Repositories;

use App\Entities\Ticket;
use InvalidArgumentException;

// Deuxième implémentation du contrat : même fonctionnement que le repository en mémoire,
// mais elle démarre avec un jeu de tickets fourni au constructeur
// (données de démonstration, jeu de test, import...).
class ArrayTicketRepository implements TicketRepositoryInterface
{
    /** @var array<int, Ticket> */
    private array $tickets = [];

    private int $nextId = 1;

    /** @param Ticket[] $initialTickets */
    public function __construct(array $initialTickets = [])
    {
        foreach ($initialTickets as $ticket) {
            if (!$ticket instanceof Ticket) {
                throw new InvalidArgumentException('ArrayTicketRepository attend uniquement des objets Ticket.');
            }

            $this->save($ticket);
        }
    }

    public function save(Ticket $ticket): Ticket
    {
        if ($ticket->getId() === null) {
            $ticket->setId($this->nextId);
        }

        $id = $ticket->getId();
        $this->tickets[$id] = $ticket;
        $this->nextId = max($this->nextId, $id + 1);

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
        if (!array_key_exists($id, $this->tickets)) {
            return false;
        }

        unset($this->tickets[$id]);

        return true;
    }
}

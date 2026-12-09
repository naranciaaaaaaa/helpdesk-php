<?php

namespace App\Services;

use App\Entities\Ticket;
use App\Entities\User;
use App\Repositories\TicketRepositoryInterface;
use InvalidArgumentException;
use RuntimeException;

// Le service regroupe les règles métier des tickets.
// Il ne sait pas où sont stockés les tickets : il passe uniquement par le contrat
// TicketRepositoryInterface, reçu dans le constructeur.
class TicketService
{
    public function __construct(
        private TicketRepositoryInterface $repository
    ) {
    }

    // Règle 1 : titre et description obligatoires, statut initial « ouvert », un demandeur
    public function createTicket(
        string $title,
        string $description,
        User $requester,
        string $priority = 'normale'
    ): Ticket {
        if (trim($title) === '') {
            throw new InvalidArgumentException('Création refusée : le titre du ticket est obligatoire.');
        }

        if (trim($description) === '') {
            throw new InvalidArgumentException('Création refusée : la description du ticket est obligatoire.');
        }

        // Le demandeur est garanti par le type User : impossible d'appeler la méthode sans lui
        $ticket = new Ticket(null, trim($title), trim($description), $priority, 'ouvert', $requester);

        return $this->repository->save($ticket);
    }

    // Règle 2 : consultation par identifiant, erreur compréhensible si absent
    public function getTicket(int $id): Ticket
    {
        $ticket = $this->repository->findById($id);

        if ($ticket === null) {
            throw new RuntimeException('Ticket introuvable : identifiant ' . $id . '.');
        }

        return $ticket;
    }

    /** @return Ticket[] */
    public function getAllTickets(): array
    {
        return $this->repository->findAll();
    }

    // Règle 3 : on ne ferme pas un ticket déjà fermé
    public function closeTicket(int $id): Ticket
    {
        $ticket = $this->getTicket($id);

        if ($ticket->getStatus() === 'ferme') {
            throw new RuntimeException('Fermeture refusée : le ticket #' . $id . ' est déjà fermé.');
        }

        $ticket->close();

        return $this->repository->save($ticket);
    }

    // Règle 4 : la suppression d'un ticket inexistant est signalée explicitement
    public function deleteTicket(int $id): void
    {
        if (!$this->repository->delete($id)) {
            throw new RuntimeException('Suppression impossible : aucun ticket avec l\'identifiant ' . $id . '.');
        }
    }
}

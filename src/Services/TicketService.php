<?php

namespace App\Services;

use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Entities\User;
use App\Exceptions\InvalidAssignmentException;
use App\Exceptions\InvalidTicketException;
use App\Exceptions\TicketAlreadyClosedException;
use App\Exceptions\TicketNotFoundException;
use App\Repositories\TicketRepositoryInterface;
use InvalidArgumentException;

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
            throw new InvalidTicketException('Création refusée : le titre du ticket est obligatoire.');
        }

        if (trim($description) === '') {
            throw new InvalidTicketException('Création refusée : la description du ticket est obligatoire.');
        }

        // Le demandeur est garanti par le type User : impossible d'appeler la méthode sans lui
        try {
            $ticket = new Ticket(null, trim($title), trim($description), $priority, TicketStatus::OPEN, $requester);
        } catch (InvalidArgumentException $e) {
            // Donnée refusée par l'entité (priorité inconnue...) : on la transforme en erreur métier,
            // en gardant l'exception d'origine pour ne pas masquer la cause
            throw new InvalidTicketException('Création refusée : ' . $e->getMessage(), 0, $e);
        }

        return $this->repository->save($ticket);
    }

    // Règle 2 : consultation par identifiant, erreur compréhensible si absent
    public function getTicket(int $id): Ticket
    {
        $ticket = $this->repository->findById($id);

        if ($ticket === null) {
            throw new TicketNotFoundException($id);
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

        if ($ticket->isClosed()) {
            throw new TicketAlreadyClosedException($id);
        }

        $ticket->close();

        return $this->repository->save($ticket);
    }

    // Règle 4 : la suppression d'un ticket inexistant est signalée explicitement
    public function deleteTicket(int $id): void
    {
        if (!$this->repository->delete($id)) {
            throw new TicketNotFoundException($id);
        }
    }

    // Règle 5 : affectation (ou réaffectation) d'un ticket à un technicien.
    // On reçoit un User quelconque, c'est ici que le métier vérifie qu'il est bien technicien.
    public function assignTicket(int $ticketId, User $technician): Ticket
    {
        $ticket = $this->getTicket($ticketId);

        if (!$technician instanceof Technician) {
            throw new InvalidAssignmentException(
                'Affectation refusée : ' . $technician->getName() . ' n\'a pas le rôle de technicien ('
                . $technician->getRole() . ').'
            );
        }

        if ($ticket->isClosed()) {
            throw new InvalidAssignmentException(
                'Affectation refusée : le ticket #' . $ticketId . ' est fermé.'
            );
        }

        $ticket->assignTo($technician);

        // Un ticket ouvert qui reçoit un technicien passe « en cours »
        if ($ticket->getStatus() === TicketStatus::OPEN) {
            $ticket->start();
        }

        return $this->repository->save($ticket);
    }
}

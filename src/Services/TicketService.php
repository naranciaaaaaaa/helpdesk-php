<?php

namespace App\Services;

use App\Entities\Client;
use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Entities\User;
use App\Exceptions\AccessDeniedException;
use App\Exceptions\InvalidAssignmentException;
use App\Exceptions\InvalidTicketException;
use App\Exceptions\TicketAlreadyClosedException;
use App\Exceptions\TicketNotFoundException;
use App\Repositories\TicketRepositoryInterface;
use App\Repositories\UserRepository;
use App\Security\TicketPolicy;
use InvalidArgumentException;

// Le service regroupe les règles métier des tickets.
// Il ne sait pas où sont stockés les tickets : il passe uniquement par le contrat
// TicketRepositoryInterface, reçu dans le constructeur.
class TicketService
{
    public const int MAX_TITLE_LENGTH = 180;         // taille de la colonne title
    public const int MIN_DESCRIPTION_LENGTH = 10;
    public const int MAX_DESCRIPTION_LENGTH = 5000;

    // $users sert à vérifier que l'auteur existe dans la base.
    // Il est absent avec les repositories en mémoire du jour 3, qui n'ont pas d'utilisateurs enregistrés.
    public function __construct(
        private TicketRepositoryInterface $repository,
        private ?UserRepository $users = null,
        private TicketPolicy $policy = new TicketPolicy()
    ) {
    }

    // Règle 1 : titre et description valides, priorité connue, statut initial « ouvert »,
    // et un demandeur qui existe
    public function createTicket(
        string $title,
        string $description,
        User $requester,
        string $priority = 'normal'
    ): Ticket {
        if (trim($title) === '') {
            throw new InvalidTicketException('Création refusée : le titre du ticket est obligatoire.');
        }

        if (trim($description) === '') {
            throw new InvalidTicketException('Création refusée : la description du ticket est obligatoire.');
        }

        // mb_strlen compte les caractères : strlen compterait 2 pour un « é »
        if (mb_strlen(trim($title)) > self::MAX_TITLE_LENGTH) {
            throw new InvalidTicketException(
                'Création refusée : le titre dépasse ' . self::MAX_TITLE_LENGTH . ' caractères.'
            );
        }

        if (mb_strlen(trim($description)) < self::MIN_DESCRIPTION_LENGTH) {
            throw new InvalidTicketException(
                'Création refusée : la description est trop courte (' . self::MIN_DESCRIPTION_LENGTH . ' caractères minimum).'
            );
        }

        if (mb_strlen(trim($description)) > self::MAX_DESCRIPTION_LENGTH) {
            throw new InvalidTicketException(
                'Création refusée : la description dépasse ' . self::MAX_DESCRIPTION_LENGTH . ' caractères.'
            );
        }

        if ($this->users !== null && $this->users->findById($requester->getId()) === null) {
            throw new InvalidTicketException("Création refusée : l'auteur du ticket n'existe pas.");
        }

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

    // Actions demandées par un utilisateur connecté : ses droits sont vérifiés avant d'agir.
    // Le ticket est cherché d'abord, pour distinguer « introuvable » de « interdit ».

    /** @return Ticket[] les tickets que cet utilisateur a le droit de voir */
    public function getTicketsFor(User $actor): array
    {
        // Un client ne voit que les siens : MySQL fait le tri
        if ($actor instanceof Client) {
            return $this->repository->findByUserId($actor->getId());
        }

        return array_values(array_filter(
            $this->repository->findAll(),
            fn (Ticket $ticket) => $this->policy->canView($actor, $ticket)
        ));
    }

    public function getTicketFor(User $actor, int $id): Ticket
    {
        $ticket = $this->getTicket($id);

        if (!$this->policy->canView($actor, $ticket)) {
            throw new AccessDeniedException("Accès refusé : vous n'avez pas le droit de consulter ce ticket.");
        }

        return $ticket;
    }

    public function changeStatusFor(User $actor, int $id, string $status): Ticket
    {
        $this->checkCanManage($actor, $id);

        return $this->changeStatus($id, $status);
    }

    public function assignTicketFor(User $actor, int $id, User $technician): Ticket
    {
        $this->checkCanManage($actor, $id);

        return $this->assignTicket($id, $technician);
    }

    public function deleteTicketFor(User $actor, int $id): void
    {
        if (!$this->policy->canDelete($actor, $this->getTicket($id))) {
            throw new AccessDeniedException('Accès refusé : seul un administrateur peut supprimer un ticket.');
        }

        $this->deleteTicket($id);
    }

    // Pour que la page n'affiche que les boutons utiles
    public function canManage(User $actor, Ticket $ticket): bool
    {
        return $this->policy->canManage($actor, $ticket);
    }

    public function canDelete(User $actor, Ticket $ticket): bool
    {
        return $this->policy->canDelete($actor, $ticket);
    }

    private function checkCanManage(User $actor, int $id): void
    {
        if (!$this->policy->canManage($actor, $this->getTicket($id))) {
            throw new AccessDeniedException("Accès refusé : vous n'avez pas le droit de modifier ce ticket.");
        }
    }

    // Règle 6 : modification du statut. Le statut arrive en texte, car il vient d'un formulaire.
    public function changeStatus(int $id, string $status): Ticket
    {
        $newStatus = TicketStatus::tryFrom($status);

        if ($newStatus === null) {
            throw new InvalidTicketException('Modification refusée : ce statut est inconnu.');
        }

        // La fermeture a déjà sa propre règle
        if ($newStatus === TicketStatus::CLOSED) {
            return $this->closeTicket($id);
        }

        $ticket = $this->getTicket($id);

        if ($ticket->isClosed()) {
            throw new InvalidTicketException('Modification refusée : le ticket #' . $id . ' est fermé.');
        }

        $ticket->changeStatus($newStatus);

        return $this->repository->save($ticket);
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

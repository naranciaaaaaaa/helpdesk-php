<?php

namespace App\Controllers;

use App\Entities\Ticket;
use App\Entities\User;
use App\Exceptions\HelpdeskException;
use App\Services\TicketService;

// Le contrôleur reçoit les demandes, appelle le service et met en forme la réponse.
// Il ne décide rien : les règles métier sont dans TicketService,
// et il ne touche jamais au repository.
//
// Seules les erreurs métier (HelpdeskException) sont rattrapées : leur message est fait
// pour l'utilisateur. Une erreur de programmation n'est pas cachée, elle remonte.
//
// Chaque action retourne un tableau :
//   ['success' => true,  ...données]
//   ['success' => false, 'error' => message compréhensible]
class TicketController
{
    public function __construct(
        private TicketService $ticketService
    ) {
    }

    // Liste des tickets
    public function index(): array
    {
        $tickets = array_map(
            fn (Ticket $ticket) => $ticket->toArray(),
            $this->ticketService->getAllTickets()
        );

        return ['success' => true, 'tickets' => $tickets];
    }

    // Détail d'un ticket
    public function show(int $id): array
    {
        try {
            $ticket = $this->ticketService->getTicket($id);

            return ['success' => true, 'ticket' => $ticket->toArray()];
        } catch (HelpdeskException $e) {
            return $this->error($e);
        }
    }

    // Création : $data contient les champs saisis (title, description, priority)
    public function create(array $data, User $requester): array
    {
        try {
            $ticket = $this->ticketService->createTicket(
                $data['title'] ?? '',
                $data['description'] ?? '',
                $requester,
                $data['priority'] ?? 'normal'
            );

            return ['success' => true, 'ticket' => $ticket->toArray()];
        } catch (HelpdeskException $e) {
            return $this->error($e);
        }
    }

    // Fermeture
    public function close(int $id): array
    {
        try {
            $ticket = $this->ticketService->closeTicket($id);

            return ['success' => true, 'ticket' => $ticket->toArray()];
        } catch (HelpdeskException $e) {
            return $this->error($e);
        }
    }

    // Modification du statut
    public function updateStatus(int $id, string $status): array
    {
        try {
            $ticket = $this->ticketService->changeStatus($id, $status);

            return ['success' => true, 'ticket' => $ticket->toArray()];
        } catch (HelpdeskException $e) {
            return $this->error($e);
        }
    }

    // Affectation à un technicien : la vérification du rôle est faite par le service
    public function assign(int $id, User $technician): array
    {
        try {
            $ticket = $this->ticketService->assignTicket($id, $technician);

            return ['success' => true, 'ticket' => $ticket->toArray()];
        } catch (HelpdeskException $e) {
            return $this->error($e);
        }
    }

    private function error(HelpdeskException $e): array
    {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

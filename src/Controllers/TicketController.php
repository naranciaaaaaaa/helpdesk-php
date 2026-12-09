<?php

namespace App\Controllers;

use App\Entities\Ticket;
use App\Entities\User;
use App\Services\TicketService;
use Exception;
use InvalidArgumentException;
use RuntimeException;

// Le contrôleur reçoit les demandes, appelle le service et met en forme la réponse.
// Il ne décide rien : les règles métier sont dans TicketService,
// et il ne touche jamais au repository.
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
        } catch (RuntimeException $e) {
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
                $data['priority'] ?? 'normale'
            );

            return ['success' => true, 'ticket' => $ticket->toArray()];
        } catch (InvalidArgumentException $e) {
            return $this->error($e);
        }
    }

    // Fermeture
    public function close(int $id): array
    {
        try {
            $ticket = $this->ticketService->closeTicket($id);

            return ['success' => true, 'ticket' => $ticket->toArray()];
        } catch (RuntimeException $e) {
            return $this->error($e);
        }
    }

    private function error(Exception $e): array
    {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

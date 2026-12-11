<?php

namespace App\Controllers;

use App\Entities\Ticket;
use App\Entities\User;
use App\Exceptions\AccessDeniedException;
use App\Exceptions\HelpdeskException;
use App\Exceptions\TicketNotFoundException;
use App\Services\TicketService;

// Le contrôleur reçoit les demandes, appelle le service et met en forme la réponse.
// Il ne décide rien : les règles métier et les droits sont vérifiés par TicketService,
// et il ne touche jamais au repository.
//
// $actor est l'utilisateur connecté, celui qui demande l'action.
//
// Seules les erreurs métier (HelpdeskException) sont rattrapées : leur message est fait
// pour l'utilisateur. Une erreur de programmation n'est pas cachée, elle remonte.
//
// Chaque action retourne un tableau :
//   ['success' => true,  ...données]
//   ['success' => false, 'error' => message compréhensible, 'code' => code HTTP]
class TicketController
{
    public function __construct(
        private TicketService $ticketService
    ) {
    }

    // Liste des tickets visibles par l'utilisateur
    public function index(User $actor): array
    {
        $tickets = array_map(
            fn (Ticket $ticket) => $ticket->toArray(),
            $this->ticketService->getTicketsFor($actor)
        );

        return ['success' => true, 'tickets' => $tickets];
    }

    // Détail d'un ticket
    public function show(int $id, User $actor): array
    {
        return $this->answer(fn () => $this->ticketService->getTicketFor($actor, $id), $actor);
    }

    // Création : $data contient les champs saisis (title, description, priority)
    public function create(array $data, User $requester): array
    {
        return $this->answer(fn () => $this->ticketService->createTicket(
            $data['title'] ?? '',
            $data['description'] ?? '',
            $requester,
            $data['priority'] ?? 'normal'
        ), $requester);
    }

    // Modification du statut
    public function updateStatus(int $id, string $status, User $actor): array
    {
        return $this->answer(fn () => $this->ticketService->changeStatusFor($actor, $id, $status), $actor);
    }

    // Fermeture
    public function close(int $id, User $actor): array
    {
        return $this->updateStatus($id, 'closed', $actor);
    }

    // Affectation à un technicien : la vérification du rôle est faite par le service
    public function assign(int $id, User $technician, User $actor): array
    {
        return $this->answer(fn () => $this->ticketService->assignTicketFor($actor, $id, $technician), $actor);
    }

    // Suppression
    public function delete(int $id, User $actor): array
    {
        try {
            $this->ticketService->deleteTicketFor($actor, $id);

            return ['success' => true];
        } catch (HelpdeskException $e) {
            return $this->error($e);
        }
    }

    // Exécute une action du service qui retourne un ticket, et met sa réponse en forme
    private function answer(callable $action, User $actor): array
    {
        try {
            $ticket = $action();

            return [
                'success'   => true,
                'ticket'    => $ticket->toArray(),
                'canManage' => $this->ticketService->canManage($actor, $ticket),
                'canDelete' => $this->ticketService->canDelete($actor, $ticket),
            ];
        } catch (HelpdeskException $e) {
            return $this->error($e);
        }
    }

    private function error(HelpdeskException $e): array
    {
        $code = match (true) {
            $e instanceof TicketNotFoundException => 404,
            $e instanceof AccessDeniedException   => 403,
            default                               => 422,
        };

        return ['success' => false, 'error' => $e->getMessage(), 'code' => $code];
    }
}

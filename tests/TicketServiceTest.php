<?php

namespace Tests;

use App\Entities\Client;
use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Exceptions\InvalidAssignmentException;
use App\Exceptions\InvalidTicketException;
use App\Exceptions\TicketAlreadyClosedException;
use App\Exceptions\TicketNotFoundException;
use App\Repositories\UserRepository;
use App\Services\TicketService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FakeTicketRepository;

// Tests des règles métier de TicketService, isolés du vrai stockage :
// le service reçoit un faux repository dont on maîtrise le contenu.
class TicketServiceTest extends TestCase
{
    private FakeTicketRepository $repository;
    private TicketService $service;
    private Client $requester;

    // Exécutée avant CHAQUE test : chaque test part d'une situation neuve
    protected function setUp(): void
    {
        $this->repository = new FakeTicketRepository();
        $this->service = new TicketService($this->repository);
        $this->requester = new Client(1, 'Alice Martin', 'alice@example.com');
    }

    private function existingTicket(int $id, TicketStatus $status): Ticket
    {
        $ticket = new Ticket($id, 'Écran noir', 'Le poste ne démarre plus.', 'high', $status, $this->requester);
        $this->repository->withTicket($ticket);

        return $ticket;
    }

    // Création

    public function testCreateValidTicketIsOpenAndSaved(): void
    {
        $ticket = $this->service->createTicket('Imprimante', 'Bourrage papier.', $this->requester);

        $this->assertSame(TicketStatus::OPEN, $ticket->getStatus());
        $this->assertSame($this->requester, $ticket->getCreator());
        $this->assertSame(1, $this->repository->saveCalls);
        $this->assertSame($ticket, $this->repository->findById($ticket->getId()));
    }

    public function testCreateTicketWithEmptyTitleIsRefused(): void
    {
        $this->expectException(InvalidTicketException::class);
        $this->expectExceptionMessage('titre');

        try {
            $this->service->createTicket('   ', 'Bourrage papier.', $this->requester);
        } finally {
            // Quoi qu'il arrive, rien ne doit avoir été enregistré
            $this->assertSame(0, $this->repository->saveCalls);
        }
    }

    public function testCreateTicketWithEmptyDescriptionIsRefused(): void
    {
        $this->expectException(InvalidTicketException::class);
        $this->expectExceptionMessage('description');

        $this->service->createTicket('Imprimante', '', $this->requester);
    }

    public function testCreateTicketWithShortDescriptionIsRefused(): void
    {
        $this->expectException(InvalidTicketException::class);
        $this->expectExceptionMessage('trop courte');

        // 9 caractères mais 10 octets, à cause du « é » : le compte se fait bien en caractères
        $this->service->createTicket('Imprimante', 'En panné.', $this->requester);
    }

    public function testCreateTicketWithTenCharactersDescriptionIsAccepted(): void
    {
        $ticket = $this->service->createTicket('Imprimante', '0123456789', $this->requester);

        $this->assertSame('0123456789', $ticket->getDescription());
    }

    public function testCreateTicketWithTooLongTitleIsRefused(): void
    {
        $this->expectException(InvalidTicketException::class);
        $this->expectExceptionMessage('180');

        $this->service->createTicket(str_repeat('a', 181), 'Bourrage papier.', $this->requester);
    }

    public function testCreateTicketWithUnknownPriorityIsRefused(): void
    {
        $this->expectException(InvalidTicketException::class);
        $this->expectExceptionMessage('Priorité');

        $this->service->createTicket('Imprimante', 'Bourrage papier.', $this->requester, 'tres-urgent');
    }

    public function testCreateTicketWithUnknownAuthorIsRefused(): void
    {
        $users = $this->createStub(UserRepository::class);
        $users->method('findById')->willReturn(null);
        $service = new TicketService($this->repository, $users);

        $this->expectException(InvalidTicketException::class);
        $this->expectExceptionMessage('auteur');

        try {
            $service->createTicket('Imprimante', 'Bourrage papier.', $this->requester);
        } finally {
            $this->assertSame(0, $this->repository->saveCalls);
        }
    }

    // Changement de statut

    #[DataProvider('validStatuses')]
    public function testChangeStatusIsSaved(string $status): void
    {
        $this->existingTicket(5, TicketStatus::OPEN);

        $this->service->changeStatus(5, $status);

        $this->assertSame($status, $this->repository->findById(5)->getStatus()->value);
        $this->assertSame(1, $this->repository->saveCalls);
    }

    public static function validStatuses(): array
    {
        return [['in_progress'], ['waiting'], ['closed']];
    }

    public function testChangeToUnknownStatusIsRefused(): void
    {
        $this->existingTicket(5, TicketStatus::OPEN);

        $this->expectException(InvalidTicketException::class);

        $this->service->changeStatus(5, 'supprime');
    }

    public function testChangeStatusOfClosedTicketIsRefused(): void
    {
        $this->existingTicket(5, TicketStatus::CLOSED);

        $this->expectException(InvalidTicketException::class);

        $this->service->changeStatus(5, 'open');
    }

    // Consultation

    public function testGetExistingTicketReturnsIt(): void
    {
        $ticket = $this->existingTicket(5, TicketStatus::OPEN);

        $this->assertSame($ticket, $this->service->getTicket(5));
    }

    public function testGetMissingTicketThrowsTicketNotFound(): void
    {
        $this->expectException(TicketNotFoundException::class);
        $this->expectExceptionMessage('Ticket introuvable : identifiant 999.');

        $this->service->getTicket(999);
    }

    // Fermeture

    public function testCloseOpenTicketSetsStatusToClosed(): void
    {
        $this->existingTicket(5, TicketStatus::OPEN);

        $closed = $this->service->closeTicket(5);

        $this->assertSame(TicketStatus::CLOSED, $closed->getStatus());
        $this->assertSame(1, $this->repository->saveCalls);
    }

    public function testCloseTicketInProgressIsAllowed(): void
    {
        $this->existingTicket(5, TicketStatus::IN_PROGRESS);

        $this->assertTrue($this->service->closeTicket(5)->isClosed());
    }

    public function testCloseAlreadyClosedTicketIsRefused(): void
    {
        $this->existingTicket(5, TicketStatus::CLOSED);

        $this->expectException(TicketAlreadyClosedException::class);

        try {
            $this->service->closeTicket(5);
        } finally {
            $this->assertSame(0, $this->repository->saveCalls);
        }
    }

    public function testCloseMissingTicketThrowsTicketNotFound(): void
    {
        $this->expectException(TicketNotFoundException::class);

        $this->service->closeTicket(999);
    }

    // Suppression

    public function testDeleteExistingTicketRemovesIt(): void
    {
        $this->existingTicket(5, TicketStatus::OPEN);

        $this->service->deleteTicket(5);

        $this->assertNull($this->repository->findById(5));
        $this->assertSame(1, $this->repository->deleteCalls);
    }

    public function testDeleteMissingTicketThrowsTicketNotFound(): void
    {
        $this->expectException(TicketNotFoundException::class);

        $this->service->deleteTicket(999);
    }

    // Affectation (défi 3)

    public function testNewTicketIsNotAssigned(): void
    {
        $ticket = $this->service->createTicket('Imprimante', 'Bourrage papier.', $this->requester);

        $this->assertFalse($ticket->isAssigned());
        $this->assertNull($ticket->getAssignedTechnician());
    }

    public function testAssignTicketToTechnicianIsSaved(): void
    {
        $this->existingTicket(5, TicketStatus::OPEN);
        $karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');

        $ticket = $this->service->assignTicket(5, $karim);

        $this->assertSame($karim, $ticket->getAssignedTechnician());
        $this->assertSame($karim, $this->repository->findById(5)->getAssignedTechnician());
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->getStatus());
        $this->assertSame(1, $this->repository->saveCalls);
    }

    public function testReassignTicketToAnotherTechnician(): void
    {
        $this->existingTicket(5, TicketStatus::OPEN);
        $karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');
        $lea = new Technician(3, 'Léa Bernard', 'lea@example.com', 'Matériel');

        $this->service->assignTicket(5, $karim);
        $ticket = $this->service->assignTicket(5, $lea);

        $this->assertSame($lea, $ticket->getAssignedTechnician());
    }

    public function testAssignTicketToNonTechnicianIsRefused(): void
    {
        $this->existingTicket(5, TicketStatus::OPEN);
        $bob = new Client(4, 'Bob Durand', 'bob@example.com');

        $this->expectException(InvalidAssignmentException::class);
        $this->expectExceptionMessage('technicien');

        try {
            $this->service->assignTicket(5, $bob);
        } finally {
            $this->assertFalse($this->repository->findById(5)->isAssigned());
        }
    }

    public function testAssignMissingTicketThrowsTicketNotFound(): void
    {
        $karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');

        $this->expectException(TicketNotFoundException::class);

        $this->service->assignTicket(999, $karim);
    }

    public function testAssignClosedTicketIsRefused(): void
    {
        $this->existingTicket(5, TicketStatus::CLOSED);
        $karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');

        $this->expectException(InvalidAssignmentException::class);

        $this->service->assignTicket(5, $karim);
    }
}

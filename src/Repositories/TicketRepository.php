<?php

namespace App\Repositories;

use App\Entities\Technician;
use App\Entities\Ticket;
use App\Entities\TicketStatus;
use App\Exceptions\TicketNotFoundException;
use DateTimeImmutable;
use PDO;

// Accès aux tickets enregistrés dans MySQL.
// Tout le SQL des tickets est ici. Les valeurs sont toujours passées à part,
// dans execute() : elles ne sont jamais collées dans la requête.
class TicketRepository implements TicketRepositoryInterface
{
    public function __construct(
        private PDO $pdo,
        private UserRepository $users
    ) {
    }

    // Lecture

    /** @return Ticket[] */
    public function findAll(): array
    {
        $statement = $this->pdo->query('SELECT * FROM tickets ORDER BY created_at DESC, id DESC');

        return array_map($this->hydrate(...), $statement->fetchAll());
    }

    public function findById(int $id): ?Ticket
    {
        $statement = $this->pdo->prepare('SELECT * FROM tickets WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /** @return Ticket[] */
    public function findByUserId(int $userId): array
    {
        $statement = $this->pdo->prepare('
            SELECT *
            FROM tickets
            WHERE user_id = :user_id
            ORDER BY created_at DESC, id DESC
        ');
        $statement->execute(['user_id' => $userId]);

        return array_map($this->hydrate(...), $statement->fetchAll());
    }

    // Écriture

    // Contrat du jour 3 : un ticket sans identifiant est créé, les autres sont modifiés
    public function save(Ticket $ticket): Ticket
    {
        if ($ticket->getId() === null) {
            $this->create($ticket);
        } elseif (!$this->update($ticket)) {
            throw new TicketNotFoundException($ticket->getId());
        }

        return $ticket;
    }

    // Enregistre un nouveau ticket et retourne l'identifiant donné par MySQL
    public function create(Ticket $ticket): int
    {
        $statement = $this->pdo->prepare('
            INSERT INTO tickets (title, description, priority, status, user_id, technician_id)
            VALUES (:title, :description, :priority, :status, :user_id, :technician_id)
        ');

        $statement->execute([
            'title'         => $ticket->getTitle(),
            'description'   => $ticket->getDescription(),
            'priority'      => $ticket->getPriority(),
            'status'        => $ticket->getStatus()->value,
            'user_id'       => $ticket->getCreator()->getId(),
            'technician_id' => $ticket->getAssignedTechnician()?->getId(),
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $ticket->setId($id);

        return $id;
    }

    // Retourne false si le ticket n'existe pas dans la base
    public function update(Ticket $ticket): bool
    {
        $statement = $this->pdo->prepare('
            UPDATE tickets
            SET title = :title,
                description = :description,
                priority = :priority,
                status = :status,
                technician_id = :technician_id
            WHERE id = :id
        ');

        $statement->execute([
            'title'         => $ticket->getTitle(),
            'description'   => $ticket->getDescription(),
            'priority'      => $ticket->getPriority(),
            'status'        => $ticket->getStatus()->value,
            'technician_id' => $ticket->getAssignedTechnician()?->getId(),
            'id'            => $ticket->getId(),
        ]);

        return $statement->rowCount() > 0;
    }

    // Retourne true si une ligne a été supprimée
    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM tickets WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    // Transforme une ligne de la table tickets en objet Ticket
    private function hydrate(array $row): Ticket
    {
        // La clé étrangère garantit que le créateur existe
        $ticket = new Ticket(
            (int) $row['id'],
            $row['title'],
            $row['description'],
            $row['priority'],
            TicketStatus::from($row['status']),
            $this->users->findById((int) $row['user_id'])
        );

        $ticket->setDates(
            new DateTimeImmutable($row['created_at']),
            new DateTimeImmutable($row['updated_at'])
        );

        if ($row['technician_id'] !== null) {
            $technician = $this->users->findById((int) $row['technician_id']);

            if ($technician instanceof Technician) {
                $ticket->assignTo($technician);
            }
        }

        return $ticket;
    }
}

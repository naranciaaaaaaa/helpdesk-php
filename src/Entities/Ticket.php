<?php

namespace App\Entities;

use App\Interfaces\NotifiableInterface;
use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;

class Ticket implements NotifiableInterface
{
    // null tant que le ticket n'a pas été enregistré : c'est le repository qui le numérote
    private ?int $id;
    private string $title;
    private string $description;
    private string $priority;
    private TicketStatus $status;

    // Dates tenues à jour par MySQL : null tant que le ticket n'a pas été relu depuis la base
    private ?DateTimeImmutable $createdAt = null;
    private ?DateTimeImmutable $updatedAt = null;

    // Relations avec les autres objets
    private User $creator;
    private ?Technician $assignedTechnician = null;   // null tant que personne n'a pris le ticket

    /** @var Comment[] */
    private array $comments = [];               // collection initialisée vide dès la déclaration

    public function __construct(
        ?int $id,
        string $title,
        string $description,
        string $priority,
        TicketStatus $status,
        User $creator
    ) {
        $this->id = $id;
        $this->description = $description;
        $this->creator = $creator;

        // On passe par les méthodes pour que les règles s'appliquent dès la création
        $this->changeTitle($title);
        $this->changePriority($priority);
        $this->changeStatus($status);
    }

    // Méthodes de lecture (getters)

    public function getId(): ?int
    {
        return $this->id;
    }

    // Appelée une seule fois, par le repository, au moment de l'enregistrement
    public function setId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Ce ticket possède déjà un identifiant.');
        }

        if ($id <= 0) {
            throw new InvalidArgumentException('Identifiant invalide : il doit être positif.');
        }

        $this->id = $id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function getStatus(): TicketStatus
    {
        return $this->status;
    }

    public function getCreator(): User
    {
        return $this->creator;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // Appelée par le repository quand il relit le ticket dans la base
    public function setDates(DateTimeImmutable $createdAt, DateTimeImmutable $updatedAt): void
    {
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    // Affectation à un technicien

    public function assignTo(Technician $technician): void
    {
        $this->assignedTechnician = $technician;
    }

    public function getAssignedTechnician(): ?Technician
    {
        return $this->assignedTechnician;
    }

    public function unassign(): void
    {
        $this->assignedTechnician = null;
    }

    public function isAssigned(): bool
    {
        return $this->assignedTechnician !== null;
    }

    // Commentaires

    public function addComment(Comment $comment): void
    {
        if ($comment->getTicket() !== $this) {
            throw new InvalidArgumentException('Ce commentaire appartient à un autre ticket.');
        }

        $this->comments[] = $comment;
    }

    /** @return Comment[] */
    public function getComments(): array
    {
        return $this->comments;
    }

    public function countComments(): int
    {
        return count($this->comments);
    }

    // Données du ticket sous forme de tableau, pratique pour l'affichage ou une réponse JSON
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'priority'    => $this->priority,
            'status'      => $this->status->value,
            'requester'   => $this->creator->getName(),
            'technician'  => $this->assignedTechnician?->getName(),
            'comments'    => $this->countComments(),
            'created_at'  => $this->createdAt?->format('d/m/Y H:i'),
        ];
    }

    // Contrat NotifiableInterface

    public function getNotificationMessage(): string
    {
        return 'Le ticket #' . $this->id . ' "' . $this->title . '" est actuellement '
            . $this->status->label() . '.';
    }

    // Méthodes métier

    public function display(): void
    {
        echo "Ticket n°" . $this->id . " : " . $this->title . PHP_EOL;
        echo "  Description : " . $this->description . PHP_EOL;
        echo "  Priorité    : " . $this->priority . PHP_EOL;
        echo "  État        : " . $this->status->value . PHP_EOL;
        echo "  Créé par    : " . $this->creator->getName() . PHP_EOL;

        $technicianName = $this->isAssigned()
            ? $this->assignedTechnician->getName()
            : "aucun technicien";
        echo "  Affecté à   : " . $technicianName . PHP_EOL;

        echo "  Commentaires (" . $this->countComments() . ")" . PHP_EOL;
        foreach ($this->comments as $comment) {
            echo "    - " . $comment->getAuthor()->getName() . " : " . $comment->getContent() . PHP_EOL;
        }
    }

    public function changeTitle(string $newTitle): void
    {
        if (trim($newTitle) === '') {
            throw new InvalidArgumentException('Titre invalide : il ne peut pas être vide.');
        }

        $this->title = $newTitle;
    }

    public function changeDescription(string $newDescription): void
    {
        if (trim($newDescription) === '') {
            throw new InvalidArgumentException('Description invalide : elle ne peut pas être vide.');
        }

        $this->description = $newDescription;
    }

    public function changePriority(string $priority): void
    {
        $allowedPriorities = [
            'low',
            'normal',
            'high',
            'urgent'
        ];

        if (!in_array($priority, $allowedPriorities, true)) {
            throw new InvalidArgumentException('Priorité invalide : valeurs possibles low, normal, high, urgent.');
        }

        $this->priority = $priority;
    }

    // Le type TicketStatus suffit à garantir un statut valide : plus besoin de liste à vérifier
    public function changeStatus(TicketStatus $status): void
    {
        $this->status = $status;
    }

    public function start(): void
    {
        $this->changeStatus(TicketStatus::IN_PROGRESS);
    }

    public function close(): void
    {
        $this->changeStatus(TicketStatus::CLOSED);
    }

    public function isClosed(): bool
    {
        return $this->status === TicketStatus::CLOSED;
    }
}

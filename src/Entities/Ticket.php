<?php

namespace App\Entities;

use App\Interfaces\NotifiableInterface;
use InvalidArgumentException;
use LogicException;

class Ticket implements NotifiableInterface
{
    // null tant que le ticket n'a pas été enregistré : c'est le repository qui le numérote
    private ?int $id;
    private string $title;
    private string $description;
    private string $priority;
    private string $status;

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
        string $status,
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

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getCreator(): User
    {
        return $this->creator;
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
            'status'      => $this->status,
            'requester'   => $this->creator->getName(),
            'technician'  => $this->assignedTechnician?->getName(),
            'comments'    => $this->countComments(),
        ];
    }

    // Contrat NotifiableInterface

    public function getNotificationMessage(): string
    {
        $statusLabels = [
            'ouvert'   => 'ouvert',
            'en_cours' => 'en cours de traitement',
            'ferme'    => 'fermé',
        ];

        return 'Le ticket #' . $this->id . ' "' . $this->title . '" est actuellement '
            . $statusLabels[$this->status] . '.';
    }

    // Méthodes métier

    public function display(): void
    {
        echo "Ticket n°" . $this->id . " : " . $this->title . PHP_EOL;
        echo "  Description : " . $this->description . PHP_EOL;
        echo "  Priorité    : " . $this->priority . PHP_EOL;
        echo "  État        : " . $this->status . PHP_EOL;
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

    public function changePriority(string $priority): void
    {
        $allowedPriorities = [
            'basse',
            'normale',
            'haute',
            'critique'
        ];

        if (!in_array($priority, $allowedPriorities, true)) {
            throw new InvalidArgumentException('Priorité invalide : valeurs possibles basse, normale, haute, critique.');
        }

        $this->priority = $priority;
    }

    public function changeStatus(string $status): void
    {
        $allowedStatuses = [
            'ouvert',
            'en_cours',
            'ferme'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException('État invalide.');
        }

        $this->status = $status;
    }

    public function close(): void
    {
        $this->changeStatus('ferme');
    }
}

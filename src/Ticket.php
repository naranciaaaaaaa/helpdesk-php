<?php

class Ticket
{
    private int $id;
    private string $title;
    private string $description;
    private string $priority;
    private string $status;

    public function __construct(
        int $id,
        string $title,
        string $description,
        string $priority,
        string $status
    ) {
        $this->id = $id;
        $this->description = $description;

        // On passe par les méthodes pour que les règles s'appliquent dès la création
        $this->changeTitle($title);
        $this->changePriority($priority);
        $this->changeStatus($status);
    }

    // Méthodes de lecture (getters)

    public function getId(): int
    {
        return $this->id;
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

    // Méthodes métier

    public function display(): void
    {
        echo "Ticket n°" . $this->id . " : " . $this->title . PHP_EOL;
        echo "  Description : " . $this->description . PHP_EOL;
        echo "  Priorité    : " . $this->priority . PHP_EOL;
        echo "  État        : " . $this->status . PHP_EOL;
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
            throw new InvalidArgumentException('Priorite invalide.');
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
            throw new InvalidArgumentException('Etat invalide.');
        }

        $this->status = $status;
    }

    public function close(): void
    {
        $this->changeStatus('ferme');
    }
}

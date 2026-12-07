<?php

class Ticket
{
    public int $id;
    public string $title;
    public string $description;
    public string $priority;
    public string $status;

    public function __construct(
        int $id,
        string $title,
        string $description,
        string $priority,
        string $status
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->priority = $priority;
        $this->status = $status;
    }

    public function display(): void
    {
        echo "Ticket n°" . $this->id . " : " . $this->title . PHP_EOL;
        echo "  Description : " . $this->description . PHP_EOL;
        echo "  Priorité    : " . $this->priority . PHP_EOL;
        echo "  État        : " . $this->status . PHP_EOL;
    }

    public function changeTitle(string $newTitle): void
    {
        $this->title = $newTitle;
    }

    public function changePriority(string $priority): void
    {
        $this->priority = $priority;
    }

    public function close(): void
    {
        $this->status = "ferme";
    }
}

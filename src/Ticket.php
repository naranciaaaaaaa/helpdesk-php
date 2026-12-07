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
}

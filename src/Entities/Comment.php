<?php

namespace App\Entities;

use App\Interfaces\NotifiableInterface;
use DateTimeImmutable;
use InvalidArgumentException;

class Comment implements NotifiableInterface
{
    private int $id;
    private Ticket $ticket;
    private User $author;
    private string $content;
    private DateTimeImmutable $createdAt;

    public function __construct(
        int $id,
        Ticket $ticket,
        User $author,
        string $content
    ) {
        if (trim($content) === '') {
            throw new InvalidArgumentException('Commentaire invalide : il ne peut pas être vide.');
        }

        $this->id = $id;
        $this->ticket = $ticket;
        $this->author = $author;
        $this->content = $content;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTicket(): Ticket
    {
        return $this->ticket;
    }

    public function getAuthor(): User
    {
        return $this->author;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    // Contrat NotifiableInterface

    public function getNotificationMessage(): string
    {
        return 'Un nouveau commentaire de ' . $this->author->getName()
            . ' a été ajouté au ticket #' . $this->ticket->getId() . '.';
    }
}

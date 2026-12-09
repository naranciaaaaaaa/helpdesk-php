<?php

namespace App\Entities;

use InvalidArgumentException;

// Classe de base de tous les utilisateurs : on ne peut pas faire « new User(...) ».
// Elle regroupe ce que Client et Technician ont en commun, écrit une seule fois.
abstract class User
{
    private int $id;
    private string $name;
    private string $email;

    public function __construct(int $id, string $name, string $email)
    {
        if (trim($name) === '') {
            throw new InvalidArgumentException('Nom invalide : il ne peut pas être vide.');
        }

        $this->id = $id;
        $this->name = $name;
        $this->changeEmail($email);
    }

    // Chaque type d'utilisateur doit dire quel est son rôle
    abstract public function getRole(): string;

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    // Méthode commune qui s'appuie sur getRole() : chaque enfant y met son propre rôle
    public function getDisplayName(): string
    {
        return $this->name . " (" . $this->getRole() . ")";
    }

    public function changeEmail(string $newEmail): void
    {
        if (filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('E-mail invalide.');
        }

        $this->email = $newEmail;
    }

    public function display(): void
    {
        echo "Utilisateur n°" . $this->id . " : " . $this->getDisplayName() . PHP_EOL;
        echo "  E-mail : " . $this->email . PHP_EOL;
    }
}

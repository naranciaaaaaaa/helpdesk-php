<?php

namespace App\Entities;

use InvalidArgumentException;

// Un technicien est un utilisateur qui prend en charge et résout les tickets
class Technician extends User
{
    private string $speciality;

    public function __construct(int $id, string $name, string $email, string $speciality)
    {
        // La partie commune (id, nom, e-mail) est initialisée par le constructeur de User
        parent::__construct($id, $name, $email);

        if (trim($speciality) === '') {
            throw new InvalidArgumentException('Spécialité invalide : elle ne peut pas être vide.');
        }

        $this->speciality = $speciality;
    }

    public function getSpeciality(): string
    {
        return $this->speciality;
    }

    public function getRole(): string
    {
        return 'Technicien';
    }

    // Redéfinition : on ajoute la spécialité au nom affiché
    public function getDisplayName(): string
    {
        return parent::getDisplayName() . " - " . $this->speciality;
    }
}

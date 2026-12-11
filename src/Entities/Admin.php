<?php

namespace App\Entities;

// Un administrateur gère l'application : utilisateurs et tous les tickets
class Admin extends User
{
    public function getRole(): string
    {
        return 'Administrateur';
    }
}

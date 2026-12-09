<?php

namespace App\Interfaces;

// Contrat : toute classe qui l'implémente sait produire un message de notification
interface NotifiableInterface
{
    public function getNotificationMessage(): string;
}

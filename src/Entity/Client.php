<?php

// Un client est un utilisateur qui signale des problèmes en créant des tickets
class Client extends User
{
    public function getRole(): string
    {
        return 'Client';
    }
}

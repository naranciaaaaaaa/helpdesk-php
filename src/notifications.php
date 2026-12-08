<?php

// Fonction polymorphe : elle accepte n'importe quel objet qui respecte le contrat
// NotifiableInterface, sans savoir s'il s'agit d'un Ticket, d'un Comment ou d'autre chose.
function displayNotification(NotifiableInterface $item): void
{
    echo $item->getNotificationMessage() . PHP_EOL;
}

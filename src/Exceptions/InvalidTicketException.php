<?php

namespace App\Exceptions;

// Les informations saisies ne permettent pas de créer le ticket (titre vide, priorité inconnue...)
class InvalidTicketException extends HelpdeskException
{
}

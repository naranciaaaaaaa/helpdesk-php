<?php

namespace App\Exceptions;

// L'affectation demandée est impossible (utilisateur qui n'est pas technicien, ticket fermé...)
class InvalidAssignmentException extends HelpdeskException
{
}

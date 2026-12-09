<?php

namespace App\Exceptions;

use RuntimeException;

// Parent commun des erreurs MÉTIER du Helpdesk (ticket introuvable, opération refusée...).
// Leur message est fait pour être lu par l'utilisateur.
// Les erreurs de PROGRAMMATION (TypeError, LogicException...) n'en héritent pas :
// elles ne sont pas rattrapées par le contrôleur, pour qu'on les voie et qu'on les corrige.
abstract class HelpdeskException extends RuntimeException
{
}

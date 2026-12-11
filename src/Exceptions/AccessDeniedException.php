<?php

namespace App\Exceptions;

// L'utilisateur est connecté, mais il n'a pas le droit de faire cette action
class AccessDeniedException extends HelpdeskException
{
}

<?php

namespace App\Services;

use App\Repositories\UserRepository;

// Vérifie l'identité d'un utilisateur. Ne connaît ni la session, ni le HTML.
class AuthService
{
    public function __construct(
        private UserRepository $users
    ) {
    }

    // Retourne la ligne de l'utilisateur, ou null si l'e-mail ou le mot de passe est faux.
    // On ne dit pas lequel des deux : ce serait révéler quelles adresses ont un compte.
    public function authenticate(string $email, #[\SensitiveParameter] string $password): ?array
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            return null;
        }

        // Le mot de passe reçu n'est jamais comparé directement au hash
        if (!password_verify($password, $user['password'])) {
            return null;
        }

        return $user;
    }
}

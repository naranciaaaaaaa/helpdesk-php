<?php

namespace App\Controllers;

use App\Entities\User;
use App\Repositories\UserRepository;
use App\Security\Session;
use App\Services\AuthService;

// Connexion, déconnexion et utilisateur connecté.
class AuthController
{
    public function __construct(
        private AuthService $authService,
        private UserRepository $users,
        private Session $session
    ) {
    }

    public function login(string $email, #[\SensitiveParameter] string $password): array
    {
        $user = $this->authService->authenticate(trim($email), $password);

        if ($user === null) {
            return ['success' => false, 'error' => 'E-mail ou mot de passe incorrect.'];
        }

        // Nouvel identifiant de session : celui d'avant la connexion ne sert plus à rien,
        // et l'ancien jeton CSRF non plus
        $this->session->regenerate();
        $this->session->remove('csrf_token');

        // Uniquement ce qui est utile : le hash du mot de passe ne va pas dans la session
        $this->session->set('user', [
            'id'        => (int) $user['id'],
            'firstname' => $user['firstname'],
            'lastname'  => $user['lastname'],
            'email'     => $user['email'],
            'role'      => $user['role'],
        ]);

        return ['success' => true];
    }

    public function logout(): void
    {
        $this->session->destroy();
    }

    // Relu dans la base à chaque page : un compte supprimé ou un rôle modifié
    // prend effet tout de suite, sans attendre la déconnexion.
    public function currentUser(): ?User
    {
        $user = $this->session->get('user');

        return $user === null ? null : $this->users->findById($user['id']);
    }
}

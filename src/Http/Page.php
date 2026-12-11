<?php

namespace App\Http;

use App\Controllers\AuthController;
use App\Entities\User;

// Ce que toutes les pages de public/ ont en commun :
// vérifier la connexion, lire un champ, afficher un template, rediriger.
class Page
{
    public function __construct(
        private AuthController $auth,
        private string $templates
    ) {
    }

    // À appeler en haut de chaque page privée : un visiteur est renvoyé vers la connexion
    public function requireLogin(): User
    {
        $user = $this->auth->currentUser();

        if ($user === null) {
            $this->redirect('login.php');
        }

        return $user;
    }

    public function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    // Champ d'un formulaire. Toujours du texte : un tableau envoyé exprès est ignoré.
    public function post(string $field): string
    {
        $value = $_POST[$field] ?? '';

        return is_string($value) ? $value : '';
    }

    // Affiche un template entre l'en-tête et le pied de page communs.
    // Chaque case de $data devient une variable dans le template.
    public function render(string $template, array $data = [], int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');

        $user = $this->auth->currentUser();
        $title = 'Helpdesk';
        extract($data);

        require $this->templates . '/layout/header.php';
        require $this->templates . '/' . $template . '.php';
        require $this->templates . '/layout/footer.php';
    }

    public function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    public function error(int $code, string $message): never
    {
        $this->render('error', ['title' => 'Erreur', 'message' => $message], $code);
        exit;
    }
}

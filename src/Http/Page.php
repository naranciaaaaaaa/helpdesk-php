<?php

namespace App\Http;

use App\Controllers\AuthController;
use App\Entities\User;
use App\Security\Csrf;
use App\Security\Session;

// Ce que toutes les pages de public/ ont en commun :
// vérifier la connexion et les formulaires, lire un champ, afficher un template, rediriger.
class Page
{
    public function __construct(
        private AuthController $auth,
        private Session $session,
        private Csrf $csrf,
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

    // À appeler avant toute action qui modifie quelque chose :
    // seule la méthode POST est acceptée, avec le jeton du formulaire.
    public function requirePost(): void
    {
        if (!$this->isPost()) {
            header('Allow: POST');
            $this->error(405, 'Méthode non autorisée.');
        }

        if (!$this->csrf->isValid($_POST['csrf_token'] ?? null)) {
            $this->error(403, 'Requête non autorisée. Rechargez la page et recommencez.');
        }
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

    // Numéro de ticket reçu du navigateur : seul un entier positif est accepté
    public function ticketId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false) {
            $this->error(404, 'Ticket introuvable.');
        }

        return $id;
    }

    // Message affiché une seule fois, sur la prochaine page
    public function flash(string $message): void
    {
        $this->session->set('flash', $message);
    }

    // Affiche un template entre l'en-tête et le pied de page communs.
    // Chaque case de $data devient une variable dans le template.
    public function render(string $template, array $data = [], int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');

        $user = $this->auth->currentUser();
        $csrfToken = $this->csrf->token();
        $flash = $this->session->get('flash');
        $this->session->remove('flash');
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

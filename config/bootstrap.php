<?php

// Démarrage commun à toutes les pages de public/.
// C'est le SEUL endroit qui assemble les objets de l'application web.

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/view.php';

use App\Controllers\AuthController;
use App\Controllers\TicketController;
use App\Database\Database;
use App\Http\Page;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use App\Security\Csrf;
use App\Security\Session;
use App\Services\AuthService;
use App\Services\TicketService;

// Une erreur technique n'est jamais montrée au visiteur :
// le détail va dans le journal, la page affiche un message simple.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);

    // On efface ce qui était déjà prêt à être affiché
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(500);
    require __DIR__ . '/../templates/erreur-technique.html';
});

ob_start();

$session = new Session();
$session->start();

$pdo = Database::getConnection();
$users = new UserRepository($pdo);

$auth = new AuthController(new AuthService($users), $users, $session);
$tickets = new TicketController(new TicketService(new TicketRepository($pdo, $users), $users));
$page = new Page($auth, $session, new Csrf($session), __DIR__ . '/../templates');

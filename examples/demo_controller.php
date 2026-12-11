<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\TicketController;
use App\Entities\Admin;
use App\Entities\Client;
use App\Repositories\InMemoryTicketRepository;
use App\Services\TicketService;

echo "===== Démonstration du contrôleur =====" . PHP_EOL . PHP_EOL;

$alice = new Client(1, 'Alice Martin', 'alice@example.com');
$admin = new Admin(99, 'Léa Bernard', 'admin@example.com');
$controller = new TicketController(new TicketService(new InMemoryTicketRepository()));

// Chaque appel déclenche une action complète, le contrôleur ne connaît pas le stockage
$responses = [
    "create (valide)"        => $controller->create(['title' => 'Imprimante hors service', 'description' => 'Bourrage papier au 2e étage.'], $alice),
    "create (titre vide)"    => $controller->create(['title' => '', 'description' => 'Sans titre'], $alice),
    "index"                  => $controller->index($admin),
    "show(1)"                => $controller->show(1, $admin),
    "show(999)"              => $controller->show(999, $admin),
    "close(1)"               => $controller->close(1, $admin),
    "close(1) une 2e fois"   => $controller->close(1, $admin),
];

foreach ($responses as $action => $response) {
    echo "--- " . $action . PHP_EOL;
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
}

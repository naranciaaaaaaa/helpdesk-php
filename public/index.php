<?php

// Point d'entrée de l'application Helpdesk.
// Lancement depuis la racine du projet :
//   php public/index.php           stockage en mémoire, vide au démarrage
//   php public/index.php --array   stockage ArrayTicketRepository, avec deux tickets déjà présents

// 1. Chargement automatique des classes par l'autoloader de Composer (PSR-4)
require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\TicketController;
use App\Entities\Client;
use App\Entities\Technician;
use App\Entities\TicketStatus;
use App\Entities\Ticket;
use App\Repositories\ArrayTicketRepository;
use App\Repositories\InMemoryTicketRepository;
use App\Repositories\TicketRepositoryInterface;
use App\Services\TicketService;

// Filet de sécurité : une erreur technique imprévue n'est jamais montrée telle quelle.
// Le détail part dans le journal d'erreurs pour le développeur, l'utilisateur lit un message simple.
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    echo PHP_EOL . "Une erreur technique est survenue. L'équipe informatique a été prévenue." . PHP_EOL;
    exit(1);
});

// 2, 3 et 4. Assemblage des dépendances : c'est le SEUL endroit qui choisit les implémentations.
// Chaque objet reçoit ce dont il a besoin par son constructeur (injection de dépendances) :
// le service ne crée jamais son repository, le contrôleur ne crée jamais son service.
function buildTicketController(TicketRepositoryInterface $repository): TicketController
{
    $service = new TicketService($repository);

    return new TicketController($service);
}

// Choix du stockage. Le service et le contrôleur fonctionnent avec les deux, sans modification.
function chooseRepository(array $arguments): TicketRepositoryInterface
{
    if (!in_array('--array', $arguments, true)) {
        return new InMemoryTicketRepository();
    }

    $accounting = new Client(50, 'Service comptabilité', 'compta@example.com');

    return new ArrayTicketRepository([
        new Ticket(null, 'Imprimante hors service', 'Bourrage papier au 2e étage.', 'normale', TicketStatus::IN_PROGRESS, $accounting),
        new Ticket(null, 'Accès VPN refusé', 'Le VPN refuse la connexion depuis la mise à jour.', 'haute', TicketStatus::OPEN, $accounting),
    ]);
}

$repository = chooseRepository($argv ?? []);
$controller = buildTicketController($repository);

// Affichage d'une liste de tickets retournée par le contrôleur
function displayTickets(array $response): void
{
    foreach ($response['tickets'] as $ticket) {
        echo "  #" . $ticket['id'] . " " . $ticket['title'] . " [" . $ticket['status'] . "]"
            . " - demandé par " . $ticket['requester'] . PHP_EOL;
    }
}

// Affichage du résultat d'une action (succès ou erreur métier)
function displayResult(string $action, array $response): void
{
    if ($response['success']) {
        $ticket = $response['ticket'];
        echo $action . " : OK, ticket #" . $ticket['id'] . " « " . $ticket['title'] . " » [" . $ticket['status'] . "]" . PHP_EOL;
    } else {
        echo $action . " : refusé, " . $response['error'] . PHP_EOL;
    }
}

echo "===== Helpdesk : scénario complet =====" . PHP_EOL;
echo "Stockage utilisé : " . $repository::class . PHP_EOL . PHP_EOL;

// 5. Scénario de démonstration

// Étape 1 : un utilisateur demandeur
$alice = new Client(1, 'Alice Martin', 'alice@example.com');
echo "1. Demandeur : " . $alice->getDisplayName() . PHP_EOL;

// Étapes 2 et 3 : deux tickets
$first = $controller->create([
    'title'       => 'Écran noir au démarrage',
    'description' => "Le poste reste sur un écran noir après le logo.",
    'priority'    => 'haute',
], $alice);
displayResult("2. Création du premier ticket", $first);

$second = $controller->create([
    'title'       => 'Problème de messagerie',
    'description' => "Les e-mails n'arrivent plus depuis ce matin.",
], $alice);
displayResult("3. Création du deuxième ticket", $second);

$firstId = $first['ticket']['id'];

// Étape 4 : liste des tickets
echo PHP_EOL . "4. Liste des tickets :" . PHP_EOL;
displayTickets($controller->index());

// Étape 5 : consultation du premier ticket
echo PHP_EOL;
displayResult("5. Consultation du ticket #" . $firstId, $controller->show($firstId));

// Étape 6 : fermeture du premier ticket
displayResult("6. Fermeture du ticket #" . $firstId, $controller->close($firstId));

// Étape 7 : nouvelle liste
echo PHP_EOL . "7. Liste après fermeture :" . PHP_EOL;
displayTickets($controller->index());

// Étape 8 : vérification du statut
$status = $controller->show($firstId)['ticket']['status'];
echo PHP_EOL . "8. Le ticket #" . $firstId . " est-il fermé ? " . ($status === TicketStatus::CLOSED->value ? "oui" : "non") . PHP_EOL;

// Étapes 9 et 10 : seconde fermeture, le service doit refuser
$secondClose = $controller->close($firstId);
displayResult("9. Seconde fermeture du ticket #" . $firstId, $secondClose);
echo "10. Opération refusée par le service ? " . ($secondClose['success'] ? "non" : "oui") . PHP_EOL;

// Bonus : un ticket inexistant est signalé proprement, sans plantage
echo PHP_EOL;
displayResult("Consultation du ticket #999", $controller->show(999));

// Bonus : affectation du deuxième ticket à un technicien (défi 3)
$secondId = $second['ticket']['id'];
$karim = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');
$assignment = $controller->assign($secondId, $karim);
displayResult("Affectation du ticket #" . $secondId . " à " . $karim->getName(), $assignment);
displayResult("Affectation du ticket #" . $secondId . " à " . $alice->getName(), $controller->assign($secondId, $alice));

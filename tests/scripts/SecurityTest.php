<?php

// Sécurité des formulaires et des accès (UC-04.6), testée avec de vraies requêtes HTTP.
// Prérequis : MySQL démarré et database/schema.sql exécuté.
// Lancement : php tests/scripts/SecurityTest.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';
require_once __DIR__ . '/navigateur.php';

use App\Database\Database;

echo "=== Jour 4 : sécurité ===" . PHP_EOL;

$pdo = Database::getConnection();
$serveur = new Serveur(8097);

$ids = [];
$navigateurs = [];
foreach (['alice' => 'user', 'bob' => 'user', 'karim' => 'technician', 'nadia' => 'technician', 'admin' => 'admin'] as $nom => $role) {
    $ids[$nom] = creerCompte($nom, $role);
    $navigateurs[$nom] = new Navigateur($serveur);
    $navigateurs[$nom]->connecter('test-web-' . $nom . '@example.com', MOT_DE_PASSE);
}
['alice' => $alice, 'bob' => $bob, 'karim' => $karim, 'nadia' => $nadia, 'admin' => $admin] = $navigateurs;

function valeur(PDO $pdo, string $column, int $id): mixed
{
    return $pdo->query('SELECT ' . $column . ' FROM tickets WHERE id = ' . $id)->fetchColumn();
}

function nombreDeTickets(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();
}

// Crée un ticket et retourne son numéro, lu dans la redirection
function creerTicket(Navigateur $auteur, array $data = []): int
{
    $reponse = $auteur->post('ticket-create.php', formulaireTicket($data));

    return preg_match('/id=(\d+)/', $reponse->location, $found) ? (int) $found[1] : 0;
}

echo PHP_EOL . "Injections SQL" . PHP_EOL;

$title = "L'écran d'accueil ne s'affiche plus";
$id = creerTicket($alice, ['title' => $title]);
verifier('SEC01', "un titre avec des apostrophes est enregistré tel quel", $id > 0 && valeur($pdo, 'title', $id) === $title);

$title = "x'); DROP TABLE tickets; -- ";
$id = creerTicket($alice, ['title' => $title]);
verifier('SEC02', "du SQL dans un titre reste du texte, la table existe toujours", $id > 0 && valeur($pdo, 'title', $id) === trim($title));

$visiteur = new Navigateur($serveur);
$reponse = $visiteur->connecter("' OR '1'='1", "' OR '1'='1");
verifier('SEC03', "du SQL dans la connexion ne connecte personne", $reponse->code === 401);

verifier('SEC04', "du SQL dans l'adresse (?id=1 OR 1=1) ne donne aucun ticket", $alice->get('ticket.php?id=' . urlencode('1 OR 1=1'))->code === 404);

echo PHP_EOL . "Injections HTML (XSS)" . PHP_EOL;

$script = '<script>alert("pirate")</script>';
$id = creerTicket($alice, ['title' => $script, 'description' => $script . ' et du texte']);
$detail = $alice->get('ticket.php?id=' . $id)->body;
$list = $alice->get('index.php')->body;
verifier('SEC05', "les balises sont affichées comme du texte dans le détail", !str_contains($detail, '<script>') && str_contains($detail, '&lt;script&gt;'));
verifier('SEC06', "les balises sont affichées comme du texte dans la liste", !str_contains($list, '<script>') && str_contains($list, '&lt;script&gt;'));

$form = $alice->post('ticket-create.php', ['title' => '"><script>', 'description' => 'court', 'priority' => 'normal']);
verifier('SEC07', "les balises sont aussi échappées quand le formulaire est réaffiché", $form->code === 422 && !str_contains($form->body, '"><script>') && str_contains($form->body, '&quot;&gt;&lt;script&gt;'));

echo PHP_EOL . "CSRF et méthodes HTTP" . PHP_EOL;

$before = nombreDeTickets($pdo);
verifier('SEC08', "un formulaire sans jeton est refusé", $alice->postBrut('ticket-create.php', formulaireTicket())->code === 403);
verifier('SEC09', "un formulaire avec un mauvais jeton est refusé", $alice->postBrut('ticket-create.php', formulaireTicket(['csrf_token' => str_repeat('a', 64)]))->code === 403);
verifier('SEC10', "le jeton d'un autre utilisateur est refusé", $alice->postBrut('ticket-create.php', formulaireTicket(['csrf_token' => $bob->jeton()]))->code === 403);
verifier('SEC11', "les formulaires refusés n'ont rien créé", nombreDeTickets($pdo) === $before);

$visiteur = new Navigateur($serveur);
verifier('SEC12', "un jeton vide, sans session, est refusé aussi", $visiteur->postBrut('login.php', ['email' => 'test-web-alice@example.com', 'password' => MOT_DE_PASSE, 'csrf_token' => ''])->code === 403);

verifier('SEC13', "modifier un statut en GET est refusé", $karim->get('ticket-status.php?id=' . $id . '&status=closed')->code === 405);
verifier('SEC14', "supprimer en GET est refusé", $admin->get('ticket-delete.php?id=' . $id)->code === 405 && valeur($pdo, 'id', $id) !== false);
verifier('SEC15', "se déconnecter en GET est refusé", $alice->get('logout.php')->code === 405 && $alice->get('index.php')->code === 200);

echo PHP_EOL . "Droits sur les tickets" . PHP_EOL;

$id = creerTicket($alice, ['title' => 'Ticket privé d\'Alice']);
verifier('SEC16', "Alice consulte son ticket", $alice->get('ticket.php?id=' . $id)->code === 200);

$refus = $bob->get('ticket.php?id=' . $id);
verifier('SEC17', "Bob ne peut pas consulter le ticket d'Alice", $refus->code === 403 && !str_contains($refus->body, 'Ticket privé'));
verifier('SEC18', "Bob ne le voit pas dans sa liste", !str_contains($bob->get('index.php')->body, 'Ticket privé'));
verifier('SEC19', "Bob ne peut pas changer son statut", $bob->post('ticket-status.php', ['id' => $id, 'status' => 'closed'])->code === 403 && valeur($pdo, 'status', $id) === 'open');
verifier('SEC20', "Alice non plus : changer le statut est réservé à l'équipe informatique", $alice->post('ticket-status.php', ['id' => $id, 'status' => 'closed'])->code === 403 && valeur($pdo, 'status', $id) === 'open');

$visiteur = new Navigateur($serveur);
$reponse = $visiteur->post('ticket-status.php', ['id' => $id, 'status' => 'closed']);
verifier('SEC21', "un visiteur non connecté ne peut rien modifier", $reponse->code === 302 && $reponse->location === 'login.php' && valeur($pdo, 'status', $id) === 'open');

verifier('SEC22', "un technicien change le statut d'un ticket non affecté", $karim->post('ticket-status.php', ['id' => $id, 'status' => 'in_progress'])->code === 302 && valeur($pdo, 'status', $id) === 'in_progress');

$pdo->prepare('UPDATE tickets SET technician_id = :technician WHERE id = :id')->execute(['technician' => $ids['karim'], 'id' => $id]);
verifier('SEC23', "Karim voit toujours le ticket qui lui est affecté", $karim->get('ticket.php?id=' . $id)->code === 200);
verifier('SEC24', "une autre technicienne ne peut plus ni le voir ni le modifier", $nadia->get('ticket.php?id=' . $id)->code === 403 && $nadia->post('ticket-status.php', ['id' => $id, 'status' => 'closed'])->code === 403);

verifier('SEC25', "ni un client ni un technicien ne peuvent supprimer", $alice->post('ticket-delete.php', ['id' => $id])->code === 403 && $karim->post('ticket-delete.php', ['id' => $id])->code === 403 && valeur($pdo, 'id', $id) !== false);
verifier('SEC26', "un administrateur peut supprimer", $admin->post('ticket-delete.php', ['id' => $id])->code === 302 && valeur($pdo, 'id', $id) === false);

$id = creerTicket($alice, ['user_id' => $ids['bob'], 'status' => 'closed']);
verifier('SEC27', "impossible de choisir l'auteur ou le statut en trafiquant le formulaire", (int) valeur($pdo, 'user_id', $id) === $ids['alice'] && valeur($pdo, 'status', $id) === 'open');

echo PHP_EOL . "Données incorrectes et erreurs" . PHP_EOL;

verifier('SEC28', "un ticket inexistant répond 404", $admin->get('ticket.php?id=999999999')->code === 404);
verifier('SEC29', "un numéro qui n'en est pas un répond 404", $admin->get('ticket.php?id=abc')->code === 404 && $admin->get('ticket.php')->code === 404 && $admin->get('ticket.php?id[]=1')->code === 404);
verifier('SEC30', "un champ envoyé sous forme de tableau est refusé sans planter", $alice->post('ticket-create.php', ['title' => ['a'], 'description' => ['b'], 'priority' => ['c']])->code === 422);
verifier('SEC31', "une priorité trafiquée est refusée", $alice->post('ticket-create.php', formulaireTicket(['priority' => 'maximale']))->code === 422);

// Serveur réglé sur un port où MySQL n'est pas
$panne = new Navigateur(new Serveur(8096, ['DB_PORT' => '1']));
$reponse = $panne->get('login.php');
verifier('SEC32', "base en panne : message simple, aucun détail technique affiché", $reponse->code === 500 && str_contains($reponse->body, 'erreur technique') && !preg_match('/SQLSTATE|PDO|root|\.php/', $reponse->body));

bilanDesTests();

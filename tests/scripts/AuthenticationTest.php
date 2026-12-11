<?php

// Connexion, session et déconnexion (UC-04.5), testées avec de vraies requêtes HTTP.
// Prérequis : MySQL démarré et database/schema.sql exécuté.
// Lancement : php tests/scripts/AuthenticationTest.php

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/verifier.php';
require_once __DIR__ . '/navigateur.php';

use App\Database\Database;

echo "=== Jour 4 : authentification ===" . PHP_EOL;

$pdo = Database::getConnection();
$serveur = new Serveur(8097);
$aliceId = creerCompte('alice');
$email = 'test-web-alice@example.com';

// Mot de passe haché
$hash = $pdo->query('SELECT password FROM users WHERE id = ' . $aliceId)->fetchColumn();
verifier('A01', "le mot de passe est enregistré sous forme de hash", $hash !== MOT_DE_PASSE && password_get_info($hash)['algo'] !== null);

// Connexion refusée
$visiteur = new Navigateur($serveur);
$inconnu = $visiteur->connecter('test-web-personne@example.com', MOT_DE_PASSE);
verifier('A02', "un e-mail inconnu est refusé", $inconnu->code === 401 && str_contains($inconnu->body, 'E-mail ou mot de passe incorrect.'));

$faux = $visiteur->connecter($email, 'mauvais');
verifier('A03', "un mauvais mot de passe est refusé, avec le même message", $faux->code === 401 && str_contains($faux->body, 'E-mail ou mot de passe incorrect.'));
verifier('A04', "le mot de passe saisi n'est jamais réaffiché dans la page", !str_contains($faux->body, 'mauvais'));

$vide = $visiteur->connecter('', '');
verifier('A05', "un formulaire vide est refusé", $vide->code === 401);

// Pages privées sans session
foreach (['index.php', 'ticket.php?id=1', 'ticket-create.php', 'ticket-status.php', 'ticket-delete.php'] as $path) {
    $reponse = $visiteur->get($path);
    verifier('A06', $path . " sans connexion renvoie vers login.php", $reponse->code === 302 && $reponse->location === 'login.php' && $reponse->body === '');
}

// Connexion acceptée
$alice = new Navigateur($serveur);
$alice->get('login.php');
$before = $alice->cookie;
$login = $alice->connecter($email, MOT_DE_PASSE);
verifier('A07', "un e-mail et un mot de passe valides connectent", $login->code === 302 && $login->location === 'index.php');
verifier('A08', "l'identifiant de session change à la connexion", $before !== null && $alice->cookie !== $before);
verifier('A09', "le cookie est HttpOnly et SameSite=Lax", str_contains($login->setCookie, 'HttpOnly') && str_contains($login->setCookie, 'SameSite=Lax'));

$index = $alice->get('index.php');
verifier('A10', "la page privée s'ouvre après connexion", $index->code === 200 && str_contains($index->body, 'Alice Test'));

$retour = $alice->get('login.php');
verifier('A11', "un utilisateur connecté n'a plus besoin de la page de connexion", $retour->code === 302 && $retour->location === 'index.php');

$ancien = new Navigateur($serveur);
$ancien->cookie = $before;
verifier('A12', "l'identifiant d'avant la connexion ne donne accès à rien", $ancien->get('index.php')->code === 302);

// Contenu de la session
$session = file_get_contents($serveur->sessions . '/sess_' . $alice->cookie);
$keys = 'a:5:{s:2:"id";i:' . $aliceId . ';s:9:"firstname"';
verifier('A13', "la session contient id, prénom, nom, e-mail et rôle", str_contains($session, $keys) && str_contains($session, '"lastname"') && str_contains($session, $email) && str_contains($session, '"role"'));
verifier('A14', "la session ne contient ni le mot de passe ni son hash", !str_contains($session, MOT_DE_PASSE) && !str_contains($session, $hash));

// Session inventée
$pirate = new Navigateur($serveur);
$pirate->cookie = 'identifiantinvente1234567890';
verifier('A15', "un identifiant de session inventé est refusé", $pirate->get('index.php')->code === 302 && $pirate->cookie !== 'identifiantinvente1234567890');

// Déconnexion
$sessionId = $alice->cookie;
$logout = $alice->post('logout.php', []);
verifier('A16', "la déconnexion renvoie vers login.php", $logout->code === 302 && $logout->location === 'login.php');
verifier('A17', "le cookie est effacé du navigateur", $alice->cookie === null);

$alice->cookie = $sessionId;
verifier('A18', "même en remettant l'ancien cookie, la page privée reste fermée", $alice->get('index.php')->code === 302);

// Compte supprimé pendant que l'utilisateur est connecté
$alice = new Navigateur($serveur);
$alice->connecter($email, MOT_DE_PASSE);
$pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $aliceId]);
verifier('A19', "un compte supprimé perd l'accès tout de suite", $alice->get('index.php')->code === 302);

bilanDesTests();

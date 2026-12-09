<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Entities\Client;
use App\Entities\Technician;
use App\Entities\User;

echo "===== Démonstration de l'héritage =====" . PHP_EOL . PHP_EOL;

$client = new Client(1, 'Alice Martin', 'alice@example.com');
$technician = new Technician(2, 'Karim Dupont', 'karim@example.com', 'Réseau');

// Les méthodes getName() et getEmail() sont écrites une seule fois, dans User
echo "Méthodes héritées de User :" . PHP_EOL;
echo "  " . $client->getName() . " - " . $client->getEmail() . PHP_EOL;
echo "  " . $technician->getName() . " - " . $technician->getEmail() . PHP_EOL;

// getRole() est redéfinie dans chaque enfant
echo PHP_EOL . "Comportement propre à chaque classe :" . PHP_EOL;
echo "  Rôle du client     : " . $client->getRole() . PHP_EOL;
echo "  Rôle du technicien : " . $technician->getRole() . PHP_EOL;
echo "  Spécialité         : " . $technician->getSpeciality() . PHP_EOL;

// Les deux objets sont des User : on peut les traiter ensemble dans une même boucle
echo PHP_EOL . "Tous les utilisateurs, traités comme des User :" . PHP_EOL;
$users = [$client, $technician];
foreach ($users as $user) {
    echo "  - " . $user->getDisplayName() . PHP_EOL;
}

// La classe abstraite ne peut pas être instanciée
echo PHP_EOL . "Tentative de new User(...) :" . PHP_EOL;
try {
    $user = new User(3, 'Personne', 'personne@example.com');
} catch (Error $e) {
    echo "  Refusé par PHP : " . $e->getMessage() . PHP_EOL;
}

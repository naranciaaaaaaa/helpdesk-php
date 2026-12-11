<?php

// Jeu de données de test : quatre utilisateurs et trois tickets.
// À lancer après database/schema.sql :  php database/seed.php
// On peut le relancer : il n'ajoute rien si les données sont déjà là.

require_once __DIR__ . '/../vendor/autoload.php';

use App\Database\Database;

$pdo = Database::getConnection();

// Mot de passe de démonstration, le même pour les quatre comptes de test.
// Seul son hash est enregistré dans la base.
$password = 'MotDePasseTest123!';

$users = [
    ['Alice', 'Martin', 'alice@example.com', 'user', null],
    ['Bob', 'Durand', 'bob@example.com', 'user', null],
    ['Karim', 'Dupont', 'karim@example.com', 'technician', 'Réseau'],
    ['Léa', 'Bernard', 'admin@example.com', 'admin', null],
];

$find = $pdo->prepare('SELECT id FROM users WHERE email = :email');
$insertUser = $pdo->prepare('
    INSERT INTO users (firstname, lastname, email, password, role, speciality)
    VALUES (:firstname, :lastname, :email, :password, :role, :speciality)
');

$ids = [];
foreach ($users as [$firstname, $lastname, $email, $role, $speciality]) {
    $find->execute(['email' => $email]);
    $id = $find->fetchColumn();

    if ($id === false) {
        $insertUser->execute([
            'firstname'  => $firstname,
            'lastname'   => $lastname,
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'role'       => $role,
            'speciality' => $speciality,
        ]);
        $id = $pdo->lastInsertId();
        echo "Utilisateur ajouté : " . $email . " (" . $role . ")" . PHP_EOL;
    }

    $ids[$email] = (int) $id;
}

if ((int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn() === 0) {
    $tickets = [
        ['Écran noir au démarrage', 'Le poste reste sur un écran noir après le logo.', 'high', 'open', 'alice@example.com', null],
        ['Imprimante hors service', "Bourrage papier permanent à l'imprimante du 2e étage.", 'normal', 'in_progress', 'alice@example.com', 'karim@example.com'],
        ['Accès VPN refusé', 'Le VPN refuse la connexion depuis la mise à jour.', 'urgent', 'open', 'bob@example.com', null],
    ];

    $insertTicket = $pdo->prepare('
        INSERT INTO tickets (title, description, priority, status, user_id, technician_id)
        VALUES (:title, :description, :priority, :status, :user_id, :technician_id)
    ');

    foreach ($tickets as [$title, $description, $priority, $status, $creator, $technician]) {
        $insertTicket->execute([
            'title'         => $title,
            'description'   => $description,
            'priority'      => $priority,
            'status'        => $status,
            'user_id'       => $ids[$creator],
            'technician_id' => $technician === null ? null : $ids[$technician],
        ]);
        echo "Ticket ajouté : " . $title . PHP_EOL;
    }
}

echo "Données de test prêtes." . PHP_EOL;

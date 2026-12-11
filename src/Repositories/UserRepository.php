<?php

namespace App\Repositories;

use App\Entities\Admin;
use App\Entities\Client;
use App\Entities\Technician;
use App\Entities\User;
use PDO;

// Accès aux utilisateurs enregistrés dans MySQL
class UserRepository
{
    /** @var array<int, User> utilisateurs déjà lus, pour ne pas refaire la même requête */
    private array $loaded = [];

    public function __construct(
        private PDO $pdo
    ) {
    }

    public function findById(int $id): ?User
    {
        if (isset($this->loaded[$id])) {
            return $this->loaded[$id];
        }

        $statement = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $this->loaded[$id] = $this->hydrate($row);
    }

    // Transforme une ligne de la table users en objet : c'est le rôle qui décide de la classe
    private function hydrate(array $row): User
    {
        $id = (int) $row['id'];
        $name = $row['firstname'] . ' ' . $row['lastname'];

        return match ($row['role']) {
            'technician' => new Technician($id, $name, $row['email'], $row['speciality'] ?? 'Généraliste'),
            'admin'      => new Admin($id, $name, $row['email']),
            default      => new Client($id, $name, $row['email']),
        };
    }
}

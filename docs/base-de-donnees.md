# Base de données du Helpdesk (jour 4)

Le script de création est dans `database/schema.sql`. Il crée la base `helpdesk` et deux tables : `users` et `tickets`. On peut le relancer sans risque, les tables existantes ne sont pas écrasées.

## Structure de la table `users`

```
+------------+-----------------------------------+------+-----+-------------------+
| Field      | Type                              | Null | Key | Default           |
+------------+-----------------------------------+------+-----+-------------------+
| id         | int unsigned                      | NO   | PRI | (auto_increment)  |
| firstname  | varchar(100)                      | NO   |     | NULL              |
| lastname   | varchar(100)                      | NO   |     | NULL              |
| email      | varchar(190)                      | NO   | UNI | NULL              |
| password   | varchar(255)                      | NO   |     | NULL              |
| role       | enum('user','technician','admin') | NO   |     | user              |
| speciality | varchar(100)                      | YES  |     | NULL              |
| created_at | datetime                          | NO   |     | CURRENT_TIMESTAMP |
+------------+-----------------------------------+------+-----+-------------------+
```

## Structure de la table `tickets`

```
+---------------+-----------------------------------------------+------+-----+-------------------+
| Field         | Type                                          | Null | Key | Default           |
+---------------+-----------------------------------------------+------+-----+-------------------+
| id            | int unsigned                                  | NO   | PRI | (auto_increment)  |
| title         | varchar(180)                                  | NO   |     | NULL              |
| description   | text                                          | NO   |     | NULL              |
| priority      | enum('low','normal','high','urgent')          | NO   |     | normal            |
| status        | enum('open','in_progress','waiting','closed') | NO   | MUL | open              |
| user_id       | int unsigned                                  | NO   | MUL | NULL              |
| technician_id | int unsigned                                  | YES  | MUL | NULL              |
| created_at    | datetime                                      | NO   | MUL | CURRENT_TIMESTAMP |
| updated_at    | datetime                                      | NO   |     | CURRENT_TIMESTAMP |
+---------------+-----------------------------------------------+------+-----+-------------------+
```

## Clés et relations

- **Clés primaires** : `users.id` et `tickets.id`. MySQL les numérote tout seul (`AUTO_INCREMENT`).
- **Clé étrangère principale** : `tickets.user_id` pointe vers `users.id`. Un utilisateur peut avoir plusieurs tickets, un ticket a un seul créateur.
- **Deuxième clé étrangère** : `tickets.technician_id` pointe aussi vers `users.id`. Elle garde l'affectation à un technicien ajoutée au jour 3. Elle est vide (`NULL`) tant que personne n'a pris le ticket.
- **Si on supprime un utilisateur** : c'est refusé s'il a créé des tickets (`ON DELETE RESTRICT`). S'il était seulement le technicien, ses tickets redeviennent non affectés (`ON DELETE SET NULL`).

## Pourquoi l'adresse e-mail doit être unique ?

Parce que c'est elle qui sert d'identifiant à la connexion. Si deux comptes avaient la même adresse, on ne saurait pas lequel ouvrir. La contrainte `UNIQUE` fait refuser le doublon par MySQL lui-même, même si le code PHP oublie de vérifier.

## Pourquoi un ticket ne peut pas être créé sans utilisateur ?

Un ticket sans auteur ne sert à rien : on ne saurait pas qui dépanner ni à qui répondre. `user_id` est donc `NOT NULL`, et la clé étrangère vérifie en plus que cet utilisateur existe vraiment.

## Choix faits par rapport au script du sujet

- `ENGINE = InnoDB` est écrit dans chaque table. WampServer utilise MyISAM par défaut, et MyISAM ignore les clés étrangères.
- Les index sont déclarés dans le `CREATE TABLE`, pour pouvoir relancer le script sans erreur.
- Colonnes ajoutées : `technician_id` et `speciality`, pour conserver les techniciens des jours 2 et 3.

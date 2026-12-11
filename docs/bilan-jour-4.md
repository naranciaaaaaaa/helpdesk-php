# Bilan du jour 4

## 1. Quelle est la différence entre une entité et un repository ?

Une entité représente un objet métier : un `Ticket` a un titre, une priorité, un statut, et il connaît ses propres règles. Elle ne sait pas qu'une base de données existe. Le repository fait le lien avec MySQL : `TicketRepository` transforme une ligne de la table en objet `Ticket` quand on lit, et un objet en ligne quand on enregistre.

## 2. Pourquoi les requêtes SQL ne doivent-elles pas être placées directement dans les contrôleurs ?

Parce que la même requête finirait recopiée dans plusieurs contrôleurs. Si une colonne change de nom, il faudrait la corriger partout. Ici tout le SQL des tickets est dans `TicketRepository`. Cela permet aussi de tester le contrôleur sans base : au jour 3 il marchait avec un simple tableau, et il n'a pas eu besoin de connaître MySQL aujourd'hui.

## 3. Quel est le rôle de PDO dans l'application ?

PDO est la classe de PHP qui parle à la base de données. Elle ouvre la connexion, envoie les requêtes préparées et rapporte les résultats. Elle lance une exception quand une requête échoue. Comme PDO fonctionne avec plusieurs bases, passer de MySQL à une autre demanderait peu de changements.

## 4. Quelle différence existe entre une requête préparée et une requête SQL construite par concaténation ?

Avec la concaténation, ce que tape l'utilisateur devient un morceau de la requête. S'il tape `' OR '1'='1`, il en change le sens. Avec une requête préparée, MySQL reçoit d'abord la requête avec des trous (`:email`), puis les valeurs à part. La valeur reste toujours une simple donnée. Le test SEC02 le montre : un titre contenant `DROP TABLE tickets` est enregistré comme un texte normal.

## 5. Pourquoi utiliser une clé étrangère entre users et tickets ?

Pour que MySQL refuse un ticket dont l'auteur n'existe pas. C'est une deuxième barrière : même si le code PHP oublie de vérifier, la base reste cohérente. Elle empêche aussi de supprimer un utilisateur qui a encore des tickets.

## 6. Quelle différence existe entre un mot de passe en clair et un mot de passe haché ?

En clair, le mot de passe est lisible par toute personne qui accède à la base, ou qui la vole. Haché, il est transformé en une suite de caractères dont on ne peut pas revenir en arrière. On peut seulement vérifier qu'un mot de passe donné correspond au hash.

## 7. À quoi servent password_hash() et password_verify() ?

`password_hash()` fabrique le hash à enregistrer. Elle ajoute une valeur aléatoire (le sel), donc deux personnes avec le même mot de passe ont deux hash différents. `password_verify()` s'utilise à la connexion : elle reçoit le mot de passe tapé et le hash de la base, et répond vrai ou faux. À cause du sel, on ne peut pas comparer avec `===`.

## 8. Pourquoi régénérer l'identifiant de session après connexion ?

Pour bloquer la fixation de session. Un pirate pourrait faire utiliser à sa victime un identifiant de session qu'il connaît déjà, puis attendre qu'elle se connecte. Avec `session_regenerate_id(true)`, l'identifiant change au moment de la connexion et l'ancien ne vaut plus rien (tests A08 et A12).

## 9. Pourquoi un utilisateur ne doit-il pas pouvoir modifier librement le ticket d'un autre utilisateur ?

Un ticket peut contenir des informations privées, et un collègue pourrait fermer une demande qui n'est pas la sienne. Être connecté ne suffit pas : il suffirait de changer le numéro dans l'adresse, `ticket.php?id=5`, pour lire tous les tickets. C'est pourquoi `TicketPolicy` vérifie les droits à chaque action, sur le serveur. Cacher le bouton ne protège de rien.

## 10. À quoi sert un jeton CSRF ?

À vérifier que le formulaire vient bien de notre site. Sans lui, une page piégée pourrait envoyer un formulaire vers le Helpdesk : le navigateur de la victime, déjà connecté, enverrait son cookie avec. Le jeton est un secret gardé dans la session et placé dans chaque formulaire, que l'autre site ne peut pas connaître.

## 11. Quelle différence existe entre validation métier et validation des données reçues du navigateur ?

La validation des données reçues regarde la forme : le champ est-il bien du texte, le numéro est-il un entier, le jeton est-il bon ? Elle se fait à l'entrée, dans `Page`. La validation métier applique les règles du Helpdesk : description d'au moins 10 caractères, ticket fermé qu'on ne modifie plus. Elle est dans `TicketService` et resterait valable sans navigateur, par exemple dans le terminal.

Les attributs HTML comme `required` ou `minlength` sont seulement un confort : on peut les contourner, donc tout est revérifié sur le serveur.

## 12. Quel est l'intérêt d'une transaction SQL ?

Regrouper plusieurs requêtes pour qu'elles réussissent toutes ou qu'aucune ne compte. Si la deuxième échoue, on annule la première avec `rollBack()` et la base ne reste pas à moitié modifiée. Les tests `TicketCrudTest` et `TicketWorkflowTest` s'en servent : ils font de vraies écritures, puis annulent tout à la fin.

## Difficultés rencontrées

- **Le moteur MyISAM de WampServer** : il ignore les clés étrangères sans prévenir. Il a fallu écrire `ENGINE = InnoDB` dans chaque table.
- **Le mode strict désactivé** : MySQL enregistrait une priorité inconnue comme une valeur vide au lieu de la refuser. Le mode strict est maintenant activé à la connexion.
- **Le contrôle du jeton CSRF du sujet** : `hash_equals($_SESSION['csrf_token'] ?? '', $token)` répond « vrai » quand il n'y a de jeton ni d'un côté ni de l'autre, car deux textes vides sont égaux. Un visiteur sans session pouvait donc passer. La classe `Csrf` refuse ce cas (test SEC12).
- **Tester des pages web** : les scripts des jours précédents appelaient directement les classes, ce qui ne teste ni les cookies ni les redirections. Les nouveaux tests lancent un vrai serveur PHP et lui envoient de vraies requêtes.

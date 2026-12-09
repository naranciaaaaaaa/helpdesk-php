# Bilan du jour 3

## 1. Quelle est la différence entre une entité et un repository ?

Une entité représente un objet métier et ses règles internes : un `Ticket` a un titre, une description, un statut, un créateur, et il sait se fermer ou changer de priorité. Elle ne sait pas où elle est rangée. Le repository, lui, s'occupe uniquement de ranger, retrouver et supprimer ces objets (`save`, `findById`, `findAll`, `delete`). Il ne décide rien sur le métier : il ne sait pas si un ticket a le droit d'être fermé.

## 2. Pourquoi le service ne doit-il pas contenir de SQL ?

Parce que son rôle est d'appliquer les règles métier, pas d'accéder aux données. S'il contenait du SQL, il serait lié à MySQL : impossible de le tester sans base de données, et il faudrait le réécrire si le stockage change. En passant par le repository, le service reste le même au jour 4, quand le repository en mémoire sera remplacé par un repository MySQL.

## 3. Quel est le rôle du contrôleur ?

Il fait le lien entre la demande de l'utilisateur et l'application. Il reçoit les informations (titre, description, identifiant), appelle la bonne méthode du service, puis met en forme la réponse : `success` à `true` avec le ticket, ou `false` avec un message d'erreur compréhensible. Il ne décide rien lui-même et ne touche jamais au repository.

## 4. Pourquoi le service dépend-il d'une interface ?

`TicketService` reçoit un `TicketRepositoryInterface`, pas une classe précise. N'importe quelle classe qui respecte ce contrat peut donc lui être donnée : `InMemoryTicketRepository`, `ArrayTicketRepository`, le faux repository des tests, et bientôt un repository MySQL. Le test `RepositorySwapTest.php` le montre : les mêmes vérifications passent avec les deux implémentations, sans changer une ligne du service.

## 5. Quel avantage apporte l'injection de dépendances ?

Chaque classe reçoit ce dont elle a besoin par son constructeur au lieu de le créer elle-même. Le choix des implémentations est fait à un seul endroit, `public/index.php`, et changer de stockage revient à changer une ligne. Surtout, on peut tester une classe seule : dans `TicketServiceTest`, le service reçoit un faux repository dont on contrôle le contenu, ce qui permet de vérifier chaque règle métier sans lancer toute l'application.

## 6. Quelle difficulté avez-vous rencontrée aujourd'hui ?

- Composer n'était pas installé sur le poste : il a fallu l'installer avant l'activité 6. En attendant, un petit autoloader PSR-4 écrit à la main a permis d'avancer sur les activités 1 à 5.
- Passer le statut en enum a cassé tous les endroits qui écrivaient `'ouvert'` ou `'ferme'` en texte (tests, démonstrations, service). C'est justement ce que l'enum empêche à l'avenir : une faute de frappe devient une erreur immédiate au lieu d'un bug silencieux.
- PHPUnit voulait exécuter les anciens scripts de test, qui ne sont pas des classes PHPUnit. Ils ont été rangés dans `tests/scripts/`, exclu par `phpunit.xml`.
- Le ticket avait besoin d'un identifiant dès sa création. Il est maintenant créé avec `null`, et c'est le repository qui le numérote au moment de l'enregistrement.

## 7. Quelle amélioration proposeriez-vous pour la prochaine version du Helpdesk ?

Remplacer le stockage en mémoire par un `MySqlTicketRepository` avec PDO et des requêtes préparées, pour que les tickets soient conservés. Ensuite, ajouter une interface web avec des formulaires qui appellent le contrôleur, un historique des changements de statut, et passer la priorité en enum comme le statut.

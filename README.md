# Helpdesk PHP

## Présentation

Helpdesk est une application interne de gestion des incidents informatiques. Les collaborateurs signalent un problème (ordinateur en panne, accès bloqué, imprimante hors service), un ticket est créé, puis l'équipe informatique le consulte, l'affecte à un technicien et le suit jusqu'à sa fermeture.

Le projet est construit en programmation orientée objet, sans base de données ni interface web pour l'instant.

- **Jour 1** : classes `Ticket` et `Utilisateur`, encapsulation et règles de validation.
- **Jour 2** : relations entre objets, héritage, classe abstraite, interface et polymorphisme.
- **Jour 3** : architecture en couches (entités, repository, service, contrôleur), namespaces, autoloading Composer, exceptions métier, enum des statuts, injection de dépendances et tests PHPUnit.

## Prérequis techniques

- PHP 8.4 en ligne de commande (PHP 8.4.28, installé avec WampServer)
- Composer 2
- Git
- Un éditeur de code (Visual Studio Code)

## Installation

Après avoir cloné le dépôt, installer les dépendances et générer l'autoloader (le dossier `vendor/` n'est pas versionné) :

```
composer install
```

PHPUnit est la seule dépendance, et elle ne sert qu'aux tests. Pour lancer l'application seule, `composer dump-autoload` suffit.

## Lancement

Depuis la racine du projet :

```
php public/index.php            # scénario complet, stockage en mémoire vide au départ
php public/index.php --array    # même scénario avec ArrayTicketRepository, deux tickets déjà présents
```

Le scénario s'affiche dans le terminal : création d'un demandeur et de deux tickets, liste, consultation, fermeture, refus d'une seconde fermeture, ticket inexistant, puis affectation à un technicien.

## Architecture en couches

Chaque couche a une seule responsabilité. Une demande traverse les couches dans cet ordre :

```
public/index.php  ->  Controller  ->  Service  ->  Repository  ->  stockage en mémoire
   (point d'entrée)   (coordonne)     (décide)     (accède aux données)
```

| Couche | Rôle | Classes |
|---|---|---|
| Entities | Représenter les objets métier | `Ticket`, `TicketStatus`, `User`, `Client`, `Technician`, `Comment` |
| Repositories | Ranger, retrouver et supprimer les tickets | `TicketRepositoryInterface`, `InMemoryTicketRepository`, `ArrayTicketRepository` |
| Services | Appliquer les règles métier | `TicketService`, `NotificationService` |
| Controllers | Recevoir une demande, appeler le service, mettre en forme la réponse | `TicketController` |
| Exceptions | Signaler les erreurs métier | `TicketNotFoundException`, `TicketAlreadyClosedException`, `InvalidTicketException`, `InvalidAssignmentException` |
| Interfaces | Contrats partagés | `NotifiableInterface` |

- Le **contrôleur** ne contient aucune règle métier et ne touche jamais au repository.
- Le **service** ne sait pas comment les tickets sont stockés : il ne connaît que `TicketRepositoryInterface`, reçu dans son constructeur. Il fonctionne avec les deux implémentations sans modification, et il fonctionnera avec un repository MySQL au jour 4.
- L'**assemblage** des objets est fait à un seul endroit, `public/index.php` (fonction `buildTicketController()`) : aucune classe n'instancie elle-même ses dépendances.

## Organisation du projet

```
helpdesk/
├── public/
│   └── index.php                          # point d'entrée : assemblage et scénario complet
├── src/
│   ├── Entities/
│   │   ├── Ticket.php                     # créateur, technicien, commentaires, statut
│   │   ├── TicketStatus.php               # enum : OPEN, IN_PROGRESS, CLOSED
│   │   ├── User.php                       # classe abstraite : id, nom, e-mail
│   │   ├── Client.php                     # hérite de User
│   │   ├── Technician.php                 # hérite de User, ajoute une spécialité
│   │   └── Comment.php
│   ├── Repositories/
│   │   ├── TicketRepositoryInterface.php  # contrat : save, findById, findAll, delete
│   │   ├── InMemoryTicketRepository.php   # tableau PHP, vide au départ
│   │   └── ArrayTicketRepository.php      # tableau PHP, rempli au constructeur
│   ├── Services/
│   │   ├── TicketService.php              # règles métier des tickets
│   │   └── NotificationService.php        # affichage polymorphe des notifications
│   ├── Controllers/
│   │   └── TicketController.php           # index, show, create, close, assign
│   ├── Exceptions/
│   │   ├── HelpdeskException.php          # parent de toutes les erreurs métier
│   │   ├── TicketNotFoundException.php
│   │   ├── TicketAlreadyClosedException.php
│   │   ├── InvalidTicketException.php
│   │   └── InvalidAssignmentException.php
│   └── Interfaces/
│       └── NotifiableInterface.php
├── tests/
│   ├── TicketServiceTest.php              # tests PHPUnit du service
│   ├── Fake/
│   │   └── FakeTicketRepository.php       # faux repository pour les tests
│   └── scripts/                           # scripts de test sans PHPUnit, un par partie
├── examples/                              # une démonstration par notion
├── docs/                                  # modélisation et bilans des jours 1 à 3
├── composer.json                          # autoload PSR-4 : App\ -> src/, Tests\ -> tests/
├── composer.lock
├── phpunit.xml
└── .gitignore                             # exclut vendor/ et le cache de PHPUnit
```

## Fonctionnalités disponibles

- **Créer un ticket** : titre et description obligatoires, statut initial « ouvert », demandeur obligatoire, priorité parmi basse, normale, haute, critique
- **Lister** les tickets et **consulter** un ticket par son identifiant
- **Fermer** un ticket, avec refus s'il est déjà fermé
- **Supprimer** un ticket, avec erreur explicite s'il n'existe pas
- **Affecter ou réaffecter** un ticket à un technicien : refus si l'utilisateur n'est pas technicien ou si le ticket est fermé. Un ticket ouvert qui reçoit un technicien passe « en cours »
- Chaque action du contrôleur retourne `['success' => true, ...]` ou `['success' => false, 'error' => message]` : une erreur métier ne fait jamais planter l'application
- Statuts limités à l'enum `TicketStatus` : `ouvert`, `en_cours`, `ferme`

## Gestion des erreurs

- Les erreurs **métier** héritent toutes de `HelpdeskException` (elle-même une `RuntimeException`). Leur message est fait pour l'utilisateur, par exemple `Ticket introuvable : identifiant 999.`. Le contrôleur les rattrape et les transforme en réponse d'erreur.
- Les erreurs de **programmation** (`TypeError`, `LogicException`...) ne sont pas rattrapées par le contrôleur, pour qu'on les voie pendant le développement.
- Dans `public/index.php`, un filet de sécurité (`set_exception_handler`) empêche qu'une erreur technique imprévue s'affiche telle quelle : le détail part dans le journal d'erreurs, l'utilisateur lit un message simple.
- Une donnée refusée par l'entité (priorité inconnue) est transformée en `InvalidTicketException` par le service, en gardant l'exception d'origine (`getPrevious()`).

## Tests réalisés

### Tests PHPUnit du service (défi 2)

```
composer test
```

ou `php vendor/bin/phpunit --testdox`. 17 tests, 33 assertions, tous au vert. Le service y reçoit un `FakeTicketRepository` : aucun vrai stockage, aucune base de données, aucun fichier externe. Ils couvrent la création (valide, titre vide, description vide), la consultation (ticket existant, ticket absent), la fermeture (ticket ouvert, en cours, déjà fermé, absent), la suppression et l'affectation (technicien, réaffectation, non-technicien, ticket absent, ticket fermé).

Vérification faite : en désactivant volontairement la règle « on ne ferme pas un ticket déjà fermé », le test `testCloseAlreadyClosedTicketIsRefused` échoue. La règle restaurée, tout repasse.

### Scripts de test

```
php tests/scripts/TicketRepositoryTest.php      # repository en mémoire (P00 à P11)
php tests/scripts/TicketServiceRulesTest.php    # règles métier du service (S01 à S12)
php tests/scripts/TicketControllerTest.php      # contrôleur et affectation (C01 à C10)
php tests/scripts/TicketExceptionTest.php       # exceptions personnalisées (E01 à E08)
php tests/scripts/TicketStatusTest.php          # enum des statuts (ST01 à ST07)
php tests/scripts/RepositorySwapTest.php        # mêmes tests avec les deux repositories (défi 1)
php tests/scripts/TicketTest.php                # tickets et relations (jours 1 et 2)
php tests/scripts/UserTest.php                  # héritage et classe abstraite (jour 2)
php tests/scripts/NotificationTest.php          # interface et polymorphisme (jour 2)
```

112 vérifications, toutes `OK`. Chaque script affiche `OK` ou `ÉCHEC` puis un bilan, et se termine avec le code 1 si une vérification échoue.

### Vérification de l'autoloading (activité 6)

Le namespace de `TicketService` a été renommé temporairement en `App\Service` : le lancement échoue avec `Class "App\Services\TicketService" not found`, car le namespace ne correspond plus au dossier. Une fois le namespace restauré, tout fonctionne.

## Démonstrations

```
php examples/demo_repository.php     # repository en mémoire
php examples/demo_service.php        # règles métier et opérations refusées
php examples/demo_controller.php     # réponses du contrôleur au format JSON
php examples/demo_jour1.php          # scénario du jour 1
php examples/demo_relations.php      # ticket, créateur, technicien et commentaires
php examples/demo_inheritance.php    # Client et Technician héritent de User
php examples/demo_polymorphism.php   # notifications d'objets différents
```

## Choix de conception

- **Identifiant attribué par le repository** : un ticket est créé avec un identifiant `null`, et c'est `save()` qui le numérote, comme le fera l'auto-incrément de MySQL au jour 4. Un identifiant ne peut plus être changé une fois attribué.
- **Dossier `Interfaces/`** : `NotifiableInterface` (jour 2) n'appartient à aucune couche, elle a son propre dossier. L'interface du repository reste dans `Repositories/`, à côté de ses implémentations.
- **`NotificationService`** : la fonction `displayNotification()` du jour 2 est devenue une méthode de service, car l'autoload PSR-4 ne charge que des classes.
- **Chargement des classes** : un petit autoloader PSR-4 écrit à la main (`spl_autoload_register`) a servi pendant les activités 1 à 5, puis il a été remplacé par celui de Composer à l'activité 6.
- **Scripts de test rangés dans `tests/scripts/`** : PHPUnit exécute tous les fichiers `*Test.php` de `tests/`. Les scripts des jours 1 à 3, qui ne sont pas des classes PHPUnit, ont été déplacés dans un sous-dossier exclu par `phpunit.xml`.
- **Rôle de technicien** : `assignTicket()` accepte n'importe quel `User`, comme le demande le défi, et c'est le service qui vérifie qu'il s'agit bien d'un `Technician`.

## Limites connues

- Les tickets sont stockés en mémoire : ils disparaissent à la fin du script. La persistance MySQL avec PDO arrive au jour 4, en ne remplaçant que le repository.
- L'application s'utilise dans le terminal, il n'y a pas encore d'interface web.
- Les utilisateurs sont créés directement dans le code, sans authentification.
- La priorité reste une chaîne de caractères vérifiée dans une liste : elle pourrait devenir une enum, comme le statut.

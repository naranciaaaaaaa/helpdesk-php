# Helpdesk PHP

## Présentation

Helpdesk est une application interne de gestion des incidents informatiques. Les collaborateurs signalent un problème (ordinateur en panne, accès bloqué, imprimante hors service), un ticket est créé, puis un technicien le prend en charge, échange avec l'utilisateur par des commentaires et le suit jusqu'à sa fermeture.

Le projet est construit en programmation orientée objet, sans base de données ni interface web pour l'instant. Les objets sont créés directement dans les scripts PHP.

- **Jour 1** : classes `Ticket` et `Utilisateur`, encapsulation et règles de validation.
- **Jour 2** : relations entre objets, héritage, classe abstraite, interface et polymorphisme.

## Prérequis techniques

- PHP 8.4 en ligne de commande
- Git
- Un éditeur de code (Visual Studio Code)

## Version de PHP utilisée

PHP 8.4.28 (CLI), installé avec WampServer.

## Exécution

Depuis la racine du projet :

```
php index.php                          # scénario complet avec trois tickets
php examples/demo_relations.php        # ticket, créateur, technicien et commentaires
php examples/demo_inheritance.php      # Client et Technician héritent de User
php examples/demo_polymorphism.php     # notifications d'objets différents
```

## Tests

```
php tests/TicketTest.php          # tickets (T01 à T09) et relations (R01 à R08)
php tests/UserTest.php            # héritage et classe abstraite (U01 à U11)
php tests/NotificationTest.php    # interface et polymorphisme (N01 à N10)
```

Chaque test affiche `OK` ou `ÉCHEC`, puis un bilan. Les tests n'utilisent pas `assert()`, qui peut être désactivé selon la configuration de PHP : ils passent par une petite fonction `verifier()` (`tests/verifier.php`). Un script se termine avec le code 1 si un test échoue.

## Organisation du projet

```
helpdesk/
├── src/
│   ├── Entity/
│   │   ├── User.php            # classe abstraite : id, nom, e-mail
│   │   ├── Client.php          # hérite de User
│   │   ├── Technician.php      # hérite de User, ajoute une spécialité
│   │   ├── Ticket.php          # créateur, technicien affecté, commentaires
│   │   └── Comment.php         # message lié à un ticket
│   ├── Contract/
│   │   └── NotifiableInterface.php
│   ├── notifications.php       # fonction polymorphe displayNotification()
│   └── bootstrap.php           # chargement de toutes les classes
├── examples/
│   ├── demo_relations.php
│   ├── demo_inheritance.php
│   └── demo_polymorphism.php
├── tests/
│   ├── TicketTest.php
│   ├── UserTest.php
│   ├── NotificationTest.php
│   └── verifier.php            # aide d'affichage des tests
├── docs/
│   ├── modelisation.md         # analyse des objets métier (jour 1)
│   ├── bilan-j1.md             # questions de recul du jour 1
│   ├── relations-objets.md     # schéma et justification des relations
│   └── bilan-jour-2.md         # questions de réflexion du jour 2
├── index.php
└── README.md
```

## Fonctionnalités réalisées au jour 2

### Relations entre objets

- Un ticket connaît son créateur, un objet `User` passé au constructeur (`getCreator()`)
- Un ticket peut être affecté à un technicien (`assignTo()`, `getAssignedTechnician()`, `unassign()`, `isAssigned()`). Sans affectation, `getAssignedTechnician()` retourne `null`
- Un ticket contient une collection de commentaires, initialisée vide (`addComment()`, `getComments()`, `countComments()`). Un commentaire qui appartient à un autre ticket est refusé
- `display()` affiche le créateur, le technicien et les commentaires

### Héritage et classe abstraite

- `User` est abstraite : `new User(...)` est impossible
- Les informations communes (id, nom, e-mail) et la validation de l'e-mail sont écrites une seule fois dans `User`
- `Client` et `Technician` héritent de `User`. Chacun redéfinit `getRole()` (« Client », « Technicien »)
- `Technician` ajoute une spécialité et appelle `parent::__construct()` pour initialiser la partie commune
- `getDisplayName()` utilise le rôle propre à chaque classe ; `Technician` la redéfinit pour y ajouter sa spécialité

### Interface et polymorphisme

- `NotifiableInterface` impose la méthode `getNotificationMessage(): string`
- `Ticket` et `Comment` l'implémentent avec un message adapté (identifiant, titre et état pour le ticket ; auteur et numéro de ticket pour le commentaire)
- `displayNotification(NotifiableInterface $item)` affiche le message de n'importe quel objet notifiable, sans `instanceof`

### Rappel du jour 1

- Propriétés privées : toute modification passe par les méthodes de la classe
- Titre vide, priorité ou état inconnus et e-mail mal formé déclenchent une `InvalidArgumentException`

## Choix de conception

- **Ancienne classe `Utilisateur`** : renommée `User` et transformée en classe abstraite, comme le demande le TP. Le prénom et le nom ont été regroupés dans une seule propriété `name`, qui correspond aux informations communes demandées (identifiant, nom, e-mail).
- **Rangement** : les classes ont été déplacées dans `src/Entity/` et l'interface dans `src/Contract/`, selon l'organisation conseillée. Un seul fichier `src/bootstrap.php` charge tout, dans le bon ordre (l'interface et le parent avant les enfants).
- **Créateur de type `User`** : n'importe quel utilisateur peut créer un ticket. En revanche, `assignTo()` n'accepte qu'un `Technician` : PHP refuse d'affecter un client (test U11).
- **Commentaire lié à son ticket** : `Comment` garde une référence vers son ticket, ce qui lui permet d'indiquer le numéro du ticket dans sa notification. `addComment()` vérifie que le commentaire appartient bien à ce ticket.
- **Date des commentaires** : enregistrée avec `DateTimeImmutable` à la création.

## Difficultés rencontrées

- PHP n'était pas reconnu dans le terminal : il était installé avec WampServer mais son dossier n'était pas dans le PATH de Windows. Ajout de `C:\wamp64\bin\php\php8.4.28` au PATH.
- Git ne versionne pas les dossiers vides : `src`, `tests` et `docs` n'apparaissent sur GitHub qu'une fois qu'ils contiennent un fichier.
- Le passage de `Utilisateur` à `User` abstraite a cassé tous les `new Utilisateur(...)` : ils ont été remplacés par `new Client(...)` ou `new Technician(...)`.
- Ajouter un créateur obligatoire au constructeur de `Ticket` a obligé à mettre à jour tous les tickets déjà créés dans `index.php` et dans les tests.
- L'ordre de chargement compte : une classe enfant ou une classe qui implémente une interface doit être chargée après son parent ou son interface.

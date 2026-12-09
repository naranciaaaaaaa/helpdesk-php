# Helpdesk PHP

## Présentation

Helpdesk est une application interne de gestion des incidents informatiques. Les collaborateurs signalent un problème (ordinateur en panne, accès bloqué, imprimante hors service), un ticket est créé, puis l'équipe informatique le consulte, l'affecte à un technicien et le suit jusqu'à sa fermeture.

Le projet est construit en programmation orientée objet, sans base de données ni interface web pour l'instant.

- **Jour 1** : classes `Ticket` et `Utilisateur`, encapsulation et règles de validation.
- **Jour 2** : relations entre objets, héritage, classe abstraite, interface et polymorphisme.
- **Jour 3** : architecture en couches (entités, repository, service, contrôleur), namespaces et chargement automatique des classes.

## Prérequis techniques

- PHP 8.4 en ligne de commande (PHP 8.4.28, installé avec WampServer)
- Composer 2 (chargement automatique des classes)
- Git
- Un éditeur de code (Visual Studio Code)

## Installation

Après avoir cloné le dépôt, générer l'autoloader de Composer (le dossier `vendor/` n'est pas versionné) :

```
composer dump-autoload
```

## Lancement

Depuis la racine du projet :

```
php public/index.php
```

Le scénario complet s'affiche dans le terminal : création d'un demandeur et de deux tickets, liste, consultation, fermeture, puis refus d'une seconde fermeture.

## Architecture en couches

Chaque couche a une seule responsabilité. Une demande traverse les couches dans cet ordre :

```
public/index.php  ->  Controller  ->  Service  ->  Repository  ->  stockage en mémoire
```

| Couche | Rôle | Classes |
|---|---|---|
| Entities | Représenter les objets métier | `Ticket`, `User`, `Client`, `Technician`, `Comment` |
| Repositories | Ranger, retrouver et supprimer les tickets | `TicketRepositoryInterface`, `InMemoryTicketRepository` |
| Services | Appliquer les règles métier | `TicketService`, `NotificationService` |
| Controllers | Recevoir une demande, appeler le service, mettre en forme la réponse | `TicketController` |
| Interfaces | Contrats partagés | `NotifiableInterface` |

Le contrôleur ne contient aucune règle métier et ne touche jamais au repository. Le service ne sait pas comment les tickets sont stockés : il ne connaît que l'interface du repository, ce qui permettra de passer à MySQL au jour 4 sans le modifier.

## Organisation du projet

```
helpdesk/
├── public/
│   └── index.php                         # point d'entrée, scénario complet
├── src/
│   ├── Entities/
│   │   ├── User.php                      # classe abstraite : id, nom, e-mail
│   │   ├── Client.php                    # hérite de User
│   │   ├── Technician.php                # hérite de User, ajoute une spécialité
│   │   ├── Ticket.php                    # créateur, technicien, commentaires
│   │   └── Comment.php
│   ├── Repositories/
│   │   ├── TicketRepositoryInterface.php # contrat : save, findById, findAll, delete
│   │   └── InMemoryTicketRepository.php  # stockage dans un tableau PHP
│   ├── Services/
│   │   ├── TicketService.php             # règles métier des tickets
│   │   └── NotificationService.php       # affichage polymorphe des notifications
│   ├── Controllers/
│   │   └── TicketController.php          # index, show, create, close
│   ├── Interfaces/
│   │   └── NotifiableInterface.php
├── examples/                             # une démonstration par notion
├── tests/                                # un script de test par partie
├── docs/                                 # modélisation et bilans
├── composer.json                         # autoload PSR-4 : App\ -> src/
├── .gitignore                            # exclut vendor/
└── README.md
```

## Fonctionnalités disponibles

- Créer un ticket : titre et description obligatoires, statut initial « ouvert », demandeur obligatoire
- Lister les tickets et consulter un ticket par son identifiant
- Fermer un ticket, avec refus si le ticket est déjà fermé
- Supprimer un ticket, avec erreur explicite si le ticket n'existe pas
- Chaque action du contrôleur retourne un tableau `['success' => true, ...]` ou `['success' => false, 'error' => message]` : une erreur métier ne fait jamais planter l'application

## Démonstrations

```
php examples/demo_repository.php     # repository en mémoire (jour 3)
php examples/demo_service.php        # règles métier du service (jour 3)
php examples/demo_controller.php     # réponses du contrôleur (jour 3)
php examples/demo_jour1.php          # scénario du jour 1
php examples/demo_relations.php      # ticket, créateur, technicien et commentaires
php examples/demo_inheritance.php    # Client et Technician héritent de User
php examples/demo_polymorphism.php   # notifications d'objets différents
```

## Tests réalisés

```
php tests/scripts/TicketRepositoryTest.php      # repository (P00 à P11)
php tests/scripts/TicketServiceRulesTest.php    # règles métier du service (S01 à S12)
php tests/scripts/TicketControllerTest.php      # contrôleur (C01 à C08)
php tests/scripts/TicketTest.php                # tickets et relations (jours 1 et 2)
php tests/scripts/UserTest.php                  # héritage et classe abstraite (jour 2)
php tests/scripts/NotificationTest.php          # interface et polymorphisme (jour 2)
```

Chaque test affiche `OK` ou `ÉCHEC`, puis un bilan. Un script se termine avec le code 1 si un test échoue.

## Limites connues

- Les tickets sont stockés en mémoire : ils disparaissent à la fin du script. La persistance MySQL arrive au jour 4.
- L'application s'utilise dans le terminal, il n'y a pas encore d'interface web.

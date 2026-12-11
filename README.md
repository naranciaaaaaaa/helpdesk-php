# Helpdesk PHP

## Présentation

Helpdesk est une application interne de gestion des incidents informatiques. Les collaborateurs se connectent et signalent un problème (ordinateur en panne, accès bloqué, imprimante hors service). L'équipe informatique consulte les tickets et les suit jusqu'à leur fermeture.

- **Jour 1** : classes `Ticket` et `Utilisateur`, encapsulation et règles de validation.
- **Jour 2** : relations entre objets, héritage, classe abstraite, interface et polymorphisme.
- **Jour 3** : architecture en couches, autoloading Composer, exceptions métier, injection de dépendances et tests PHPUnit.
- **Jour 4** : base de données MySQL avec PDO, interface web, connexion des utilisateurs et sécurité.

## Prérequis

- PHP 8.4 (PHP 8.4.28, installé avec WampServer)
- MySQL (livré avec WampServer)
- Composer 2 et Git
- Extensions PHP : `pdo_mysql` et `mbstring` pour l'application, `curl` pour les tests

Pour vérifier les extensions :

```
php -m
```

## Installation

### 1. Récupérer le projet

```
git clone https://github.com/naranciaaaaaaa/helpdesk-php.git
cd helpdesk-php
git checkout j4
composer install
```

### 2. Créer la base de données

Démarrer MySQL (WampServer), puis exécuter le script de création, au choix :

- dans phpMyAdmin : onglet « Importer », fichier `database/schema.sql`
- ou dans un terminal : `mysql -u root < database/schema.sql`

Le script crée la base `helpdesk` avec les tables `users` et `tickets`. Sa structure est expliquée dans [docs/base-de-donnees.md](docs/base-de-donnees.md).

### 3. Configurer la connexion

Copier `.env.example` en `.env`, puis y mettre ses propres valeurs. Avec WampServer, dont l'utilisateur `root` n'a pas de mot de passe :

```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=helpdesk
DB_USER=root
DB_PASSWORD=
```

Le fichier `.env` n'est jamais envoyé sur GitHub. Sans fichier `.env`, ce sont ces mêmes valeurs qui sont utilisées.

### 4. Créer les utilisateurs de test

```
php database/seed.php
```

| E-mail | Rôle |
|---|---|
| `alice@example.com` | utilisatrice |
| `bob@example.com` | utilisateur |
| `karim@example.com` | technicien |
| `admin@example.com` | administratrice |

Mot de passe des quatre comptes : `MotDePasseTest123!`. Ce sont des comptes de démonstration, seul le hash du mot de passe est enregistré dans la base.

## Lancement

```
php -S localhost:8000 -t public
```

Puis ouvrir http://localhost:8000 dans le navigateur. Le `-t public` est important : seul le dossier `public/` est visible depuis le navigateur, pas le fichier `.env` ni le code.

## Fonctionnalités disponibles

- **Se connecter** et **se déconnecter**. Sans connexion, aucune page n'est accessible à part le formulaire.
- **Lister** et **consulter** les tickets que l'on a le droit de voir
- **Créer** un ticket : titre obligatoire (180 caractères maximum), description de 10 caractères minimum, priorité basse, normale, haute ou urgente. Le ticket reçoit le statut « ouvert ».
- **Changer le statut** d'un ticket : ouvert, en cours, en attente, fermé. Un ticket fermé ne change plus.
- **Supprimer** un ticket

Chacun n'a accès qu'à ce qui le concerne :

| | Voir | Changer le statut | Supprimer |
|---|---|---|---|
| Utilisateur | ses tickets | non | non |
| Technicien | ses tickets, ceux qui lui sont affectés et ceux que personne n'a pris | ceux qui lui sont affectés et ceux que personne n'a pris | non |
| Administrateur | tous | tous | tous |

## Architecture en couches

Une demande traverse les couches dans cet ordre, chacune avec une seule responsabilité :

```
public/*.php  ->  Controller  ->  Service  ->  Repository  ->  MySQL
  (page web)     (coordonne)     (décide)     (exécute le SQL)
```

| Dossier | Rôle |
|---|---|
| `public/` | Les pages web, seules visibles depuis le navigateur |
| `templates/` | Le HTML des pages |
| `config/` | Connexion à MySQL et assemblage des objets (`bootstrap.php`) |
| `src/Http/` | Ce que les pages ont en commun : exiger la connexion, vérifier un formulaire, afficher un template |
| `src/Controllers/` | `TicketController` et `AuthController` : reçoivent la demande et appellent le service |
| `src/Services/` | `TicketService` (règles métier), `AuthService` (vérification des identifiants), `NotificationService` |
| `src/Repositories/` | `TicketRepository` et `UserRepository` (MySQL), et les repositories en mémoire du jour 3 |
| `src/Entities/` | Les objets métier : `Ticket`, `TicketStatus`, `User`, `Client`, `Technician`, `Admin`, `Comment` |
| `src/Security/` | `Session`, `Csrf` (jeton des formulaires) et `TicketPolicy` (qui a le droit de faire quoi) |
| `src/Database/` | `Database` : ouvre la connexion PDO |
| `src/Exceptions/` | Les erreurs métier, qui héritent toutes de `HelpdeskException` |
| `database/` | `schema.sql` (création de la base) et `seed.php` (données de test) |
| `tests/` | Tests PHPUnit, et scripts de test dans `tests/scripts/` |
| `examples/` | Démonstrations des jours 1 à 3, dans le terminal et sans base de données |
| `docs/` | Modélisation, base de données et bilans |

Le passage à MySQL n'a pas changé le rôle des couches : `TicketService` ne connaît toujours que `TicketRepositoryInterface` pour accéder aux tickets. Il marche avec MySQL comme avec un tableau en mémoire.

## Sécurité

| Risque | Protection | Où |
|---|---|---|
| Injection SQL | Requêtes préparées, aucune valeur collée dans une requête | `src/Repositories/` |
| Injection HTML (XSS) | Toutes les données affichées passent par `e()`, qui appelle `htmlspecialchars()` | `config/view.php`, `templates/` |
| Formulaire envoyé par un autre site (CSRF) | Jeton secret dans chaque formulaire, connexion et déconnexion comprises | `src/Security/Csrf.php` |
| Vol de mot de passe | `password_hash()` et `password_verify()`, le hash ne va jamais dans la session | `src/Services/AuthService.php` |
| Vol de session | Identifiant changé à la connexion, cookie `HttpOnly` et `SameSite`, `Secure` si le site est en HTTPS | `src/Security/Session.php` |
| Accès au ticket d'un autre | Droits vérifiés sur le serveur à chaque action | `src/Security/TicketPolicy.php` |
| Action déclenchée par un simple lien | Modifier, supprimer et se déconnecter n'acceptent que POST | `src/Http/Page.php` |
| Détails techniques affichés | Le détail d'une erreur va dans le journal, le visiteur lit un message simple | `config/bootstrap.php` |

## Tests

MySQL doit être démarré et `database/schema.sql` exécuté. Les tests n'abîment pas la base : ils annulent ou effacent ce qu'ils ont créé.

```
composer test                                   # PHPUnit : 27 tests du service

php tests/scripts/DatabaseConnectionTest.php    # connexion PDO
php tests/scripts/DatabaseSchemaTest.php        # tables, clés et contraintes
php tests/scripts/TicketCrudTest.php            # créer, lire, modifier, supprimer
php tests/scripts/TicketWorkflowTest.php        # du contrôleur jusqu'à MySQL
php tests/scripts/AuthenticationTest.php        # connexion, session, déconnexion
php tests/scripts/SecurityTest.php              # injections, XSS, CSRF, droits
```

Les deux derniers lancent un vrai serveur PHP et lui envoient de vraies requêtes, comme un navigateur.

| Test | Vérifications | Résultat |
|---|---|---|
| PHPUnit | 27 tests | tous passés |
| Connexion PDO | 8 | toutes `OK` |
| Structure de la base | 10 | toutes `OK` |
| CRUD | 19 | toutes `OK` |
| Parcours complet de création | 14 | toutes `OK` |
| Authentification | 23 | toutes `OK` |
| Sécurité | 32 | toutes `OK` |
| Scripts des jours 1 à 3 | 112 | toutes `OK` |

Pour être sûr que les tests de sécurité servent à quelque chose, plusieurs protections ont été retirées exprès, une par une (jeton CSRF, échappement, droits, changement d'identifiant de session) : à chaque fois, au moins un test est passé en échec.

## Fonctionnalités non terminées

- L'affectation d'un ticket à un technicien existe dans le service depuis le jour 3, mais pas encore dans l'interface web.
- Les commentaires (jour 2) ne sont pas enregistrés dans MySQL.
- Il n'y a pas de page pour créer un compte : les utilisateurs sont ajoutés par `seed.php`.
- Le nombre de tentatives de connexion n'est pas limité.
- L'interface est simple, elle sera finalisée au jour 5.

Questions de recul et difficultés rencontrées : [docs/bilan-jour-4.md](docs/bilan-jour-4.md)

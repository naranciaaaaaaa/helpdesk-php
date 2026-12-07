# Helpdesk PHP, jour 1

## Présentation

Helpdesk est une application interne de gestion des incidents informatiques. Les collaborateurs signalent un problème (ordinateur en panne, accès bloqué, imprimante hors service), un ticket est créé, puis le service informatique le suit jusqu'à sa fermeture.

Ce dépôt contient la première brique de l'application : la modélisation des tickets et des utilisateurs en programmation orientée objet, sans base de données ni interface web.

## Prérequis techniques

- PHP 8.4 en ligne de commande
- Git
- Un éditeur de code (Visual Studio Code)

## Version de PHP utilisée

PHP 8.4.28 (CLI), installé avec WampServer.

## Exécution

Depuis la racine du projet :

```
php index.php
```

Pour lancer les tests de la classe `Ticket` :

```
php tests/test-ticket.php
```

## Organisation du projet

```
helpdesk/
├── src/
│   ├── Ticket.php          # classe Ticket
│   └── Utilisateur.php     # classe Utilisateur
├── tests/
│   └── test-ticket.php     # tests T01 à T09
├── docs/
│   ├── modelisation.md     # analyse des objets métier
│   └── bilan-j1.md         # questions de recul du jour 1
├── index.php               # scénario complet avec trois tickets (T10)
└── README.md
```

## Fonctionnalités disponibles

- Créer un ticket avec un identifiant, un titre, une description, une priorité et un état
- Afficher les informations d'un ticket
- Modifier le titre d'un ticket (un titre vide est refusé)
- Changer la priorité d'un ticket (valeurs autorisées : basse, normale, haute, critique)
- Changer l'état d'un ticket (valeurs autorisées : ouvert, en_cours, ferme)
- Fermer un ticket
- Créer un utilisateur, l'afficher et modifier son e-mail (un e-mail mal formé est refusé)
- Propriétés privées : toute modification passe par les méthodes de la classe
- Les valeurs invalides déclenchent une `InvalidArgumentException` et ne sont pas enregistrées

## Tests réalisés

| ID | Scénario | Résultat |
|---|---|---|
| T01 | Instancier un ticket | OK |
| T02 | Créer deux tickets indépendants | OK |
| T03 | Lire le titre avec `getTitle()` | OK |
| T04 | Modifier le titre | OK |
| T05 | Modifier la priorité (critique) | OK |
| T06 | Priorité inconnue (urgente++) | exception déclenchée |
| T07 | Titre vide | exception déclenchée |
| T08 | Fermer un ticket | état « ferme » |
| T09 | Accès direct à une propriété privée | refusé par PHP |
| T10 | Scénario complet (`index.php`) | OK |

## Difficultés rencontrées

- PHP n'était pas reconnu dans le terminal : il était installé avec WampServer mais son dossier n'était pas dans le PATH de Windows. Ajout de `C:\wamp64\bin\php\php8.4.28` au PATH.
- Git ne versionne pas les dossiers vides : `src`, `tests` et `docs` n'apparaissent sur GitHub qu'une fois qu'ils contiennent un fichier.
- Comprendre la différence entre une classe (le modèle) et un objet (une instance remplie avec ses propres valeurs).

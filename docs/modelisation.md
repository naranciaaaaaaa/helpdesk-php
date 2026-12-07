# Modélisation du projet Helpdesk

## Vue d'ensemble

| Objet | Propriétés possibles | Comportements possibles |
|---|---|---|
| Ticket | identifiant, titre, description, priorité, état | afficher, modifier le titre, changer la priorité, fermer |
| Utilisateur | identifiant, nom, prénom, e-mail | afficher les informations, modifier l'e-mail |

## Objet Ticket

Un ticket représente une demande ou un incident signalé au service informatique.

| Propriété | Nom dans le code | Type | Valeurs autorisées |
|---|---|---|---|
| Identifiant | `id` | `int` | nombre entier unique |
| Titre | `title` | `string` | texte non vide |
| Description | `description` | `string` | texte libre |
| Priorité | `priority` | `string` | basse, normale, haute, critique |
| État | `status` | `string` | ouvert, en_cours, ferme |

| Comportement | Méthode |
|---|---|
| Afficher les informations du ticket | `display()` |
| Modifier le titre | `changeTitle()` |
| Changer la priorité | `changePriority()` |
| Changer l'état | `changeStatus()` |
| Fermer le ticket | `close()` |

## Objet Utilisateur

Un utilisateur représente le collaborateur qui signale un problème.

| Propriété | Nom dans le code | Type |
|---|---|---|
| Identifiant | `id` | `int` |
| Nom | `lastName` | `string` |
| Prénom | `firstName` | `string` |
| E-mail | `email` | `string` |

| Comportement | Méthode |
|---|---|
| Afficher les informations | `display()` |
| Modifier l'e-mail | `changeEmail()` |

## Distinction données et comportements

- Les **propriétés** décrivent l'état d'un objet : ce qu'il contient.
- Les **méthodes** décrivent ses comportements : ce qu'il sait faire.
- Les informations d'un ticket (titre, priorité, état) ne sont pas mélangées avec celles d'un utilisateur (nom, e-mail).

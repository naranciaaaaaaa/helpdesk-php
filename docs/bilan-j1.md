# Bilan du jour 1

## 1. Quelle est la différence entre une classe et un objet ?

Une classe est un modèle : elle décrit les propriétés et les méthodes que posséderont les objets, sans contenir de données réelles. Un objet est une instance concrète de cette classe, créée avec `new`, qui possède ses propres valeurs. Dans le projet, `Ticket` est la classe, et le ticket « Ordinateur ne démarre plus » est un objet.

## 2. Pourquoi peut-on créer plusieurs objets à partir d'une même classe ?

Parce que la classe ne fait que décrire une structure. Chaque appel à `new Ticket(...)` crée un nouvel objet indépendant avec ses propres valeurs. Modifier le titre du ticket 1 ne change pas celui du ticket 2 (test T02).

## 3. Quel est le rôle du constructeur ?

Le constructeur (`__construct`) est une méthode appelée automatiquement au moment du `new`. Il initialise les propriétés de l'objet avec les valeurs reçues, ce qui évite de créer un objet incomplet. Dans `Ticket`, il passe aussi par les méthodes de modification pour que les règles métier s'appliquent dès la création.

## 4. À quoi servent les propriétés ?

Les propriétés stockent les données d'un objet, c'est-à-dire son état : pour un ticket, son identifiant, son titre, sa description, sa priorité et son état.

## 5. Quelle est la différence entre une propriété et une méthode ?

Une propriété est une donnée (ce que l'objet contient), une méthode est une action (ce que l'objet sait faire). `$priority` est une propriété, `changePriority()` est une méthode.

## 6. Pourquoi utilise-t-on des propriétés privées ?

Une propriété privée ne peut pas être lue ni modifiée directement depuis l'extérieur de la classe. Cela empêche par exemple d'écrire `$ticket->priority = "priorite_inconnue"`. Toute modification doit passer par une méthode de la classe, qui peut vérifier la valeur avant de l'enregistrer (test T09).

## 7. Quel est le rôle d'une méthode publique ?

Une méthode publique est le moyen autorisé pour utiliser l'objet depuis l'extérieur : lire une valeur (`getTitle()`) ou la modifier de façon contrôlée (`changeTitle()`, `close()`).

## 8. Pourquoi faut-il contrôler les valeurs reçues par une méthode ?

Pour qu'un objet reste toujours cohérent. Sans contrôle, un ticket pourrait avoir un titre vide ou une priorité « urgente++ » qui n'existe pas. Dans `Ticket`, une valeur invalide déclenche une `InvalidArgumentException` et n'est pas enregistrée (tests T06 et T07).

## 9. Quelle différence existe entre une méthode d'instance et une méthode statique ?

Une méthode d'instance s'appelle sur un objet précis (`$ticket->close()`) et travaille avec ses données grâce à `$this`. Une méthode statique s'appelle directement sur la classe (`EmailValidator::isValid($email)`), sans créer d'objet, car elle ne dépend pas de l'état d'un objet particulier.

## 10. Pourquoi est-il préférable de séparer la classe Ticket du fichier qui exécute le scénario ?

La classe décrit le fonctionnement d'un ticket, le scénario l'utilise. En les séparant, la même classe peut être réutilisée par plusieurs fichiers (`index.php`, `tests/test-ticket.php`) sans être recopiée, et le code est plus facile à lire et à faire évoluer.

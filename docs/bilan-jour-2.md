# Bilan du jour 2

## 1. Pourquoi un ticket ne doit-il pas hériter de User ?

L'héritage traduit une relation « est un ». Un technicien est un utilisateur, mais un ticket n'est pas un utilisateur : c'est une demande qui a été créée par un utilisateur. Le ticket « possède » donc une référence vers son créateur (propriété `$creator` de type `User`), ce qui est une association et non un héritage. S'il héritait de `User`, un ticket aurait un e-mail et un rôle, ce qui n'a aucun sens.

## 2. Quel est l'intérêt de rendre User abstraite ?

Dans l'application, il n'existe pas d'utilisateur « tout court » : c'est soit un client, soit un technicien. Rendre `User` abstraite empêche de créer un objet incomplet avec `new User(...)` et oblige chaque type d'utilisateur à fournir sa méthode `getRole()`. La classe sert de base commune : l'identifiant, le nom, l'e-mail et la validation de l'e-mail ne sont écrits qu'une seule fois.

## 3. Quelle différence existe-t-il entre une classe abstraite et une interface ?

Une classe abstraite est un parent : elle contient du code réel (propriétés, méthodes) que les enfants récupèrent, et une classe ne peut avoir qu'un seul parent. Une interface ne contient que des signatures de méthodes, sans code ni propriétés : c'est un contrat. Une classe peut implémenter plusieurs interfaces, et des classes sans lien de famille (comme `Ticket` et `Comment`) peuvent signer le même contrat.

## 4. Pourquoi utiliser une interface pour les notifications ?

Parce que des objets très différents doivent pouvoir être notifiés : un ticket, un commentaire, et demain peut-être une affectation ou un changement de statut. Ils n'ont rien en commun côté héritage, mais ils savent tous produire un message. L'interface `NotifiableInterface` garantit qu'ils ont tous la méthode `getNotificationMessage()`, et la fonction `displayNotification()` peut les traiter sans les connaître.

## 5. Quel est l'intérêt du polymorphisme dans une application qui doit évoluer ?

On écrit le code une seule fois pour un type général, et il fonctionne avec toutes les classes qui respectent ce type. Ajouter une nouvelle classe notifiable ne demande aucune modification de `displayNotification()` : il suffit que la nouvelle classe implémente l'interface. On évite les suites de `if` ou de `instanceof` qu'il faudrait compléter à chaque nouveauté.

## 6. Pourquoi est-il préférable qu'un service dépende d'une interface plutôt que d'une classe concrète ?

Si un service dépend d'une classe précise, il faut le modifier dès qu'on veut changer cette classe. S'il dépend d'une interface, on peut lui donner n'importe quelle classe qui respecte le contrat (envoi par e-mail, notification interne, SMS) sans toucher au service. Le code est plus facile à faire évoluer et à tester, car on peut aussi lui fournir une fausse implémentation pendant les tests.

## 7. Dans quel cas une relation entre objets est-elle préférable à l'héritage ?

Quand la relation est du type « possède un » ou « utilise un » et non « est un ». Un ticket a un créateur, un technicien affecté et des commentaires : ce sont des relations entre objets. L'héritage n'est adapté que lorsqu'une classe est vraiment une version spécialisée d'une autre, comme `Technician` par rapport à `User`.

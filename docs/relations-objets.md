# Relations entre les objets du Helpdesk

## Schéma simplifié

```
                    «abstract»
                       User
              id, name, email
              getRole() abstraite
                    ▲      ▲
          hérite de │      │ hérite de
                    │      │
                 Client   Technician
                           speciality

  ┌──────────────────────────────┐            «interface»
  │            Ticket            │ ─ ─ ─ ─ ▷  NotifiableInterface
  │ creator            : User    │ ──────▶ User         (1, obligatoire)
  │ assignedTechnician : ?Tech.  │ ──────▶ Technician   (0 ou 1)
  │ comments           : array   │ ◆─────▶ Comment      (0 à n)
  └──────────────────────────────┘
                                             Comment ─ ─ ─ ▷ NotifiableInterface
                                             author : User
                                             ticket : Ticket

  ──▶  association          ◆──▶  composition
  ──▷  héritage (extends)   ─ ─▷  implémentation (implements)
```

## Analyse des situations

| Situation | Classes | Relation | Justification |
|---|---|---|---|
| Un ticket est créé par un utilisateur | `Ticket`, `User` | Association | Le ticket connaît son créateur, mais l'utilisateur existe indépendamment du ticket et peut en créer plusieurs. Le créateur est passé au constructeur. |
| Un ticket peut être affecté à un technicien | `Ticket`, `Technician` | Association optionnelle | Le technicien existe avant et après le ticket. La propriété vaut `null` tant que personne ne l'a pris en charge, et `unassign()` la remet à `null`. |
| Un ticket contient plusieurs commentaires | `Ticket`, `Comment` | Composition | Les commentaires n'ont de sens qu'à l'intérieur de leur ticket. Le ticket gère sa collection (`addComment()`, `getComments()`) et refuse un commentaire qui appartient à un autre ticket. |
| Un technicien est un utilisateur spécialisé | `Technician`, `User` | Héritage | Relation « est un » : un technicien a tout ce qu'a un utilisateur (id, nom, e-mail) plus une spécialité, et un rôle qui lui est propre. |
| Un commentaire est un élément associé à un ticket | `Comment`, `Ticket` | Association | Le commentaire garde une référence vers son ticket pour pouvoir dire dans sa notification à quel ticket il appartient. |

## Pourquoi Technician hérite de User, et pas Ticket

- **« Est un »** : un technicien **est un** utilisateur. L'héritage évite de réécrire l'identifiant, le nom, l'e-mail et la validation de l'e-mail.
- **« Possède un »** : un ticket **a un** créateur. Si `Ticket` héritait de `User`, un ticket aurait un e-mail et un rôle, ce qui n'a pas de sens métier. On utilise donc une propriété qui pointe vers un objet `User`.

## Association ou composition pour les commentaires

Dans une **association**, les deux objets vivent indépendamment : supprimer un ticket ne supprime ni son créateur ni son technicien. Dans une **composition**, la partie dépend du tout : un commentaire sans son ticket n'a plus d'utilité. C'est pour cela que les commentaires sont rangés dans une collection gérée par le ticket, alors que le créateur et le technicien sont de simples références.

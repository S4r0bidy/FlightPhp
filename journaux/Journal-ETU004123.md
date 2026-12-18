# Journal de bord individuel

**Nom et prénom :** HARIMALALA Elisa
**Numéro étudiant :** ETU004123
**Binôme avec :** ANDRIANTSIFERANA Nomena Sarobidy (ETU004349)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 |18/12 11h30| 1 |disponibilité |a9d3e4f |Ylang 14/01/2027: deja reserver | Pour verifier la disponibilite d'un Bungalow il ne faut surtout pas oublier de verifier si sa date de depart est aussi une date valide |
| 2 |18/12 13h15 | 2 | Remis, taxe et acompte  | 3f99bd2 | Pour Ylang le bungalow Ylang coûte 120 000 Ar par nuit donc on test 8 nuits :Comme le séjour dure 8 nuits, le client bénéficie de 10 % de remise:1 032 000 × 10 % = 103 200 Ar avec Net après remise :1 032 000 − 103 200 = 928 800 Ar, la taxe est de 2 000 Ar par adulte et par nuit, limitée à 7 nuits:2 × 2 000 × 7 = 28 000 Ar en total: 928 800 + 28 000 = 956 800 Ar avec l'acompte représente 30 % du net : 928 800 × 30 % = 278 640 Ar.Puisqu'elle est arondi au millieu supérieur on devrait avoir 279 000 Ar | L'arrondi au millier supérieur est asser compliquer a calculer |
| 3 | 18/12 15h30 | 3 | reservation sur | 0b651a5 | reservation Ylang le 01/02/2027 jusqu'au 05/02/2027 la reservation a ete accorder | La reservation ne peut pas etre accepter si la chambre n'est pas disponible, la date valide, le sejour minimal, capaciter non depasser, devie recalculer |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `10dd9a9`| Validation de la demande marche correctement | aucun|
| 2 | `832f469` | Saisons, week-end, séjour minimal on ete bien adapter au code remise, taxe et acompte que j'ai fais  | aucun |
| 3 | `6ee5833` | Annulation: la penaliter d'annulation et le fait que la penaliter double la haute saison marche | aucun |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` |`9f7f171` |
| 2 | `niveau-2` |`e0d6566` |
| 3 | `niveau-3` |`47144fd` |

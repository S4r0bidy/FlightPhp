# Journal de bord individuel 

**Nom et prénom :** ANDRIANTSIFERANA Nomena Sarobidy
**Numéro étudiant :** ETU004349
**Binôme avec :** HARIMALALA Elisa (ETU004123)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h31 | 1 | Validation de la demande : dates (R1), capacité (R3), durée et adultes (R4) | `10dd9a9` | Vanille 2/4 : demande acceptable ; Ylang 2/1 : refus de capacité ; 31 nuits : refus ; arrivée passée : refus ; date invalide : refus de date seul | R à S |
| 2 | 18/12 13h19 | 2 | Saisons, week-end, séjour minimal et prix des nuits (R5 à R7) | `832f469` | Vanille 4→7 févr. 2027 : 612 000 Ar ; Vanille 13→18 juil. 2027 : 1 350 000 Ar ; 24→27 déc. refus (5 nuits min) ; 14→16 juil. refus (3 nuits min) ; 20→23 déc. accepté | Relecture : `estWeekEnd` testait vendredi/samedi, corrigé en samedi/dimanche (format `N` = 6 et 7) |
| 3 | 18/12 14h15 | 2 | Vérification de R8 à R12 et corrections : import de `CalculDevis`, retour du contrôle R7 avec R2, libellé « Nombre de nuits » dans le devis | `e0d25e7` | Exemples A à H conformes ; `  FALY@exemple.mg ` reconnu (8 %) ; acompte 7 jours avant = 30 %, 6 jours = net entier ; 24 → 27 déc. refusé (5 nuits minimum) ; 14 → 16 juil. refusé (3 nuits minimum) | Sans l'import, tout devis valide renvoyait une erreur 500. Le contrôle R7 avait disparu au commit `4f490a2` |
| 4 | 18/12 15h18 | 3 | Annulation : pénalité R13 et R14, suppression logique (statut ANNULEE, pénalité, remboursement, annulee_le) | `6ee5833` | Reservation Rakoto (Ylang, 10→14 janv. 2027, net 456 000, versé 137 000) : annulation à 14 j → 0 % (remb. 137 000), à 7 j → 30 % (pén. 136 800, remb. 200), à 5 j → 70 % (pén. 319 200, reste dû 182 200) ; refus : réservation inconnue, déjà annulée, séjour terminé | R14 : seuils doublés si la nuit d'arrivée est de haute saison |
| 5 | 18/12 15h28 | 3 | Annulation : pénalité R13 et R14, suppression logique (statut ANNULEE, pénalité, remboursement, annulee_le) | `b63e4a9` | Rakoto (Ylang, 10→14 janv. 2027, net 456 000, versé 137 000) : 14 j avant → 0 % (remb. 137 000) ; 7 j avant → 30 % (pén. 136 800, remb. 200) ; 5 j avant → 70 % (pén. 319 200, reste dû 182 200) ; refus : inconnue, déjà annulée, séjour terminé ; haute saison : seuils doublés (28/14/4) | Bug corrigé : UPDATE manquait le WHERE id = :id ; R14 (haute saison) ajouté ; message déplacé au niveau supérieur |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `5788bea` | Relecture de `Disponibilite` : la condition `debut < depart AND fin > arrivee` couvre bien le chevauchement d'une nuit, avec les mêmes bornes `[debut, fin[` pour les fermetures. Les fermetures sont comptées dans la même requête que les réservations, et l'option `$idReservation` est prête pour modifier un séjour. Vérifié : Ylang 14→16 janv. refusé, 16→18 janv. accepté ; Vanille 27 févr.→1 mars accepté, 2→4 mars refusé (fermeture). | — (aucune correction nécessaire) |
| 2 | `980c4dd`, `4f490a2` | Relecture de R8 à R12 (`CalculRemise`, `CalculTaxe`, `CalculAcompte`, `CalculDevis`). Les formules sont justes : plus forte remise (égalité → durée), 10 % dès 7 nuits, 15 % dès 14 nuits, fidélité 5 % / 8 % sans majuscules ni espaces autour de l'email, taxe 2 000 Ar par adulte sur 7 nuits max et jamais remisée, acompte 30 % arrondi au millier supérieur plafonné au net, net entier si arrivée dans moins de 7 jours. Trois défauts trouvés : `public/index.php` ne chargeait pas `CalculDevis` (erreur 500 sur tout devis valide) et le contrôle R7 avait disparu ; `CalculDevis` affichait le nombre de nuits comme un montant (« 3 Ar ») ; `reservable` devait rester à `false` tant que `POST /reserver` n'existe pas. | `e0d25e7` (import ajouté, R7 restauré avec R2, libellé « 3 nuit(s) », `reservable` à `false`) |
| 3 | `0b651a5` | Relecture du code d'annulation (R13, R14) et de réservation sûre (R9, R15) : vérification du WHERE dans l'UPDATE, des seuils doublés en haute saison, du BEGIN IMMEDIATE et du filtre statut = 'CONFIRMEE' dans Disponibilite |  |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` |`9f7f171` |
| 2 | `niveau-2` |`e0d6566` |
| 3 | `niveau-3` |`47144fd` |

# Notes du binôme

**Binôme :** Nomena Saobidy ANDRIANTSIFERANA (A) et Elisa HARIMALALA (B)
**Groupe / classe :** P18 A et P18 B

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | 65% | 35% |
| 2 | 45% | 55% |
| 3 | 45% | 55% |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- `ValidationDemande.php` : valide une demande de séjour (R1 dates, R3 capacité, R4 durée et au moins un adulte) et retourne la liste des refus.

- `Disponibilite.php` : vérifie qu'un bungalow est libre sur la période (R2), en comptant les réservations CONFIRMEE et les fermetures en conflit.

- `Saison.php` : donne le coefficient de saison d'une nuit (R5) — haute 150, moyenne 120, basse 100.

- `PrixNuits.php` : calcule le prix de chaque nuit avec la majoration week-end (R6) et le prix de toutes les nuits d'un séjour.

- `SejourMinimal.php` : calcule le minimum de nuits (5, 3 ou 1) et renvoie le refus si le séjour est trop court (R7).

- `CalculAcompte.php` : calcule l'acompte (30 % du net arrondi au millier supérieur, ou net entier si arrivée dans moins de 7 jours).

- `CalculDevis.php` : assemble le devis complet (nuits, sous-total, remise, net, taxe, total, acompte) en utilisant les autres classes.

- `CalculRemise.php` : calcule la remise de longue durée et la remise de fidélité, puis retient la plus forte.

- `CalculTaxe.php` : calcule la taxe de séjour (2 000 Ar par adulte et par nuit, sur 7 nuits max).


## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. **Question 1.** Quelle condition unique, avec deux comparaisons, couvre les quatre cas ? Un dessin de deux segments sur une droite aide beaucoup.

      debut1 < fin2  ET  debut2 < fin1


        P1 :  10──11──12──13──14──15──16

        Cas 1 : P2 commence à 14      → aucune nuit commune        → non

        Cas 2 : P2 = 13──14──15       → nuit 13 commune             → oui

        Cas 3 : P1 = 10────────────20, P2 = 12──13 → nuit 12 commune → oui
        
        Cas 4 : P1 = P2 = 10──12      → nuits 10 et 11 communes    → oui


2. **Question 2.** Pourquoi la disponibilité doit-elle accepter une arrivée le jour d'un départ ? Donnez un exemple de la vie réelle.

    Un séjour occupe les nuits de `[arrivée, départ[`. La nuit du départ n'est donc pas occupée. Une arrivée le jour d'un départ ne crée pas de nuit commune, donc pas de conflit.

    Exemple : un client quitte le bungalow le 14 janvier au matin. Un autre arrive le 14 janvier. Le ménage se fait dans la journée. Le bungalow est bien disponible.

    Dans le code, la condition depart > arrivee (14 > 14) est fausse, donc Disponibilite::verifier() ne compte aucun conflit.


3. **Question 3.**  Dans l'exemple C, la remise de fidélité est écartée. Dans l'exemple E, elle n'existe pas du tout. Expliquez la différence entre « non cumulable » (R10) et « non applicable » (R9).

    Dans C, la remise de fidélité existe : Faly a 5 séjours terminés, donc 8 % sont possibles. Mais le séjour dure 7 nuits, donc la remise longue durée (10 %) s'applique aussi. La règle R10 dit qu'on garde une seule remise, la plus forte. La fidélité est donc « non cumulable » : elle est possible, mais on l'écarte. Dans E, le séjour a une nuit de haute saison. La règle R9 dit que la fidélité ne s'applique jamais dans ce cas. Elle est donc « non applicable » : elle n'existe pas pour ce séjour, même si Faly a assez de séjours.

4. **Question 4.** Dans l'exemple F, la taxe est de 28 000 Ar pour 14 nuits. Pourquoi ?

    La taxe est de 2 000 Ar par adulte et par nuit, mais seulement sur 7 nuits au maximum par adulte. Dans F, il y a 2 adultes (valeur par défaut) : 2 adultes × 7 nuits × 2 000 Ar = 28 000 Ar. Les 7 nuits suivantes ne sont pas taxées. Sans le plafond, on aurait eu 2 × 14 × 2 000 = 56 000 Ar.


5. **Question 5.** Une arrivée le 14 juillet 2027 (saison moyenne) et une arrivée le 15 juillet 2027 (haute saison), annulées 13 jours avant, ont des pénalités différentes (30 % et 70 %). Pourquoi ?

    Dans de la saison tarifaire dans laquelle se trouve la date d'arrivée il y a une pénalité d'annulation qui dépend de la saison du séjour, et pas uniquement du nombre de jours avant l'arrivée.
    Dans la haute saison la penaliter est doubler

6. **Question 6.** Pourquoi supprimer la ligne (DELETE) serait une erreur pour la gérante ? Citez deux informations perdues.

    Supprimer la ligne efface : (1) la pénalité, le remboursement et la date d'annulation (trace financière), et (2) l'historique des séjours terminés du client (nécessaire pour la remise de fidélité R9).

7. **Question 7.** Entre « vérifier la disponibilité » et « insérer », deux clients peuvent se croiser. Dessinez la séquence d'événements qui produit une double réservation, puis expliquez en quoi BEGIN IMMEDIATE l'empêche.

    - Client A vérifie la disponibilité → libre.
    - Client B vérifie la disponibilité → libre (A n'a pas encore inséré).
    - Client A insère sa réservation.
    - Client B insère sa réservation → double réservation.

    BEGIN IMMEDIATE prend le verrou d'écriture SQLite avant la lecture. Quand B tente son BEGIN IMMEDIATE, il attend que A ait fait COMMIT ou ROLLBACK. La vérification de B voit alors la réservation de A et refuse l'insertion.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.

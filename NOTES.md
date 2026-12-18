# Notes du binôme

**Binôme :** Nomena Saobidy ANDRIANTSIFERANA (A) et Elisa HARIMALALA (B)
**Groupe / classe :** P18 A et P18 B

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | 65% | 35% |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- `ValidationDemande.php` : valide une demande de séjour (R1 dates, R3 capacité, R4 durée et au moins un adulte) et retourne la liste des refus.

- `Disponibilite.php` : vérifie qu'un bungalow est libre sur la période (R2), en comptant les réservations CONFIRMEE et les fermetures en conflit.

- Saison.php : donne le coefficient de saison d'une nuit (R5) — haute 150, moyenne 120, basse 100.

- PrixNuits.php : calcule le prix de chaque nuit avec la majoration week-end (R6) et le prix de toutes les nuits d'un séjour.

- SejourMinimal.php : calcule le minimum de nuits (5, 3 ou 1) et renvoie le refus si le séjour est trop court (R7).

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


2. **Question 2 (à noter dans `NOTES.md`).** Pourquoi la disponibilité doit-elle accepter une arrivée le jour d'un départ ? Donnez un exemple de la vie réelle.

    Un séjour occupe les nuits de `[arrivée, départ[`. La nuit du départ n'est donc pas occupée. Une arrivée le jour d'un départ ne crée pas de nuit commune, donc pas de conflit.

    Exemple : un client quitte le bungalow le 14 janvier au matin. Un autre arrive le 14 janvier. Le ménage se fait dans la journée. Le bungalow est bien disponible.

    Dans le code, la condition depart > arrivee (14 > 14) est fausse, donc Disponibilite::verifier() ne compte aucun conflit.


## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.

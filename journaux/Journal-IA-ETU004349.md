# Journal de bord individuel 

**Nom et prénom :** ANDRIANTSIFERANA Nomena Sarobidy
**Numéro étudiant :** ETU004349
**Binôme avec :** HARIMALALA Elisa (ETU004123)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | | | | | | | |
| 2 | 13h19 | Freebuff (Buffy) | Relecture du code R5 à R7 et rédaction de la ligne de journal | Gardée après correction | Correction de `estWeekEnd` : jours 6 et 7 au lieu de 5 et 6 | Script CLI : bornes des saisons, jours de week-end, prix des nuits et cas R7 de l'énoncé | `832f469` |
| 3 | 15h29 | Codebuff (Buffy) | Vérifier et corriger le code d'annulation niveau 3 (R13, R14) personne A | Gardée et modifiée | Ajout WHERE id dans l'UPDATE, ajout R14 haute saison (seuils doublés), déplacement du message au niveau supérieur, imports Dates et Saison | php -l, test Saison::estHaute et Dates::ecartJours | `b63e4a9` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.

# Journal de bord individuel

**Nom et prénom :** HARIMALALA Elisa
**Numéro étudiant :** ETU004123
**Binôme avec :** ANDRIANTSIFERANA Nomena Sarobidy (ETU004349)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 |11h35 |Chatgpt |Genere la class disponibilite | Les fonctions de verifiction de disponibilite| | Ylang 14/01/2027: deja reserver | a9d3e4f |
| 2 |13h 30 |Chatgpt | generer les class CalculRemise,Taxe et Acompe| Arrondissement millieu superieur garder, assembler tout les devie dans une seul class: rejeter | separer la class devie en 4 partie dofferent |sejour de longue duree:reservtion Ylang, le bungalow Ylang coûte 120 000 Ar par nuit donc on test 8 nuits :Comme le séjour dure 8 nuits, le client bénéficie de 10 % de remise:1 032 000 × 10 % = 103 200 Ar avec Net après remise :1 032 000 − 103 200 = 928 800 Ar, la taxe est de 2 000 Ar par adulte et par nuit, limitée à 7 nuits:2 × 2 000 × 7 = 28 000 Ar en total: 928 800 + 28 000 = 956 800 Ar avec l'acompte représente 30 % du net : 928 800 × 30 % = 278 640 Ar.Puisqu'elle est arondi au millieu supérieur on devrait avoir 279 000 Ar |3f99bd2 |
| 3 | 14h30 | Chatgpt  | Avec ses donnees et ses conditions pour les remis, taxe et acompte combien doit etre le prix du sejours| pour l'example precedant 278 640 Ar |  arondir au millieu pour donner 279 000 Ar| reservation pour le bungalow Ylang pendant 8jours | 3f99bd2 |
| 4 | 15h30 | Chatgpt | Comment faire pour faire une reservation sur | Reponce garder :ajouter POST /reserver | Changer 'reservable' => false en 'reservable' => true sur devis dans index | reservation Ylang le 01/02/2027 jusqu'au 05/02/2027 la reservation a ete accorder | 0b651a5 |
## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
L'iA a melanger tout les calclules remis,taxe et acompte dans une seul class et c'etait difficile de les distinges correctement.
2. Une chose comprise grâce à elle :
Grace a l'IA je pense avoir compris le fonctionement des arrondis 
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.

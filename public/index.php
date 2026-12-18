<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public
// Depuis le dossier du projet.

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\CalculDevis;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Saison;
use Bungalows\SejourMinimal;
use Bungalows\ValidationDemande;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page principale.
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();

    Flight::render('accueil', $extra + [
        'bungalows' => $db->query(
            'SELECT * FROM bungalow ORDER BY id'
        )->fetchAll(),

        'reservations' => $db->query("
            SELECT r.*, b.nom AS bungalow
            FROM reservation r
            JOIN bungalow b ON b.id = r.id_bungalow
            ORDER BY r.arrivee, r.id
        ")->fetchAll(),

        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/**
 * Lit les champs du formulaire.
 */
function demande(): array
{
    $d = Flight::request()->data;

    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/**
 * Récupère le jour de simulation.
 */
function jourDuFormulaire(): string
{
    $jour = (string) (
        Flight::request()->data->jour
        ?: Flight::request()->query->jour
    );

    return $jour !== '' ? $jour : date('Y-m-d');
}

/*
|--------------------------------------------------------------------------
| PAGE D'ACCUEIL
|--------------------------------------------------------------------------
*/

Flight::route('GET /', fn () => page());

/*
|--------------------------------------------------------------------------
| POST /devis
|--------------------------------------------------------------------------
| Validation, disponibilité et calcul du devis.
|--------------------------------------------------------------------------
*/

Flight::route('POST /devis', function (): void {
    $d = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    // 1. Récupération du bungalow.
    $stmt = $db->prepare("
        SELECT id, nom, capacite, prix_base
        FROM bungalow
        WHERE id = :id
    ");

    $stmt->execute([
        'id' => $d['id_bungalow'],
    ]);

    $bungalow = $stmt->fetch() ?: null;

    $saisie = $d + ['jour' => $jour];

    // 2. Validation de la demande.
    $erreurs = ValidationDemande::valider(
        $d,
        $bungalow,
        $jour
    );

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);

        return;
    }

    // 3. Vérification du séjour minimal et de la disponibilité.
    $disponibilite = new Disponibilite($db);

    $verification = $disponibilite->verifier(
        $d['id_bungalow'],
        $d['arrivee'],
        $d['depart']
    );

    $erreurs = array_merge(
        SejourMinimal::valider(
            $d['arrivee'],
            $d['depart']
        ),
        $verification['erreurs']
    );

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);

        return;
    }

    // 4. Calcul du devis complet.
    $calculDevis = new CalculDevis($db);

    $devis = $calculDevis->calculer(
        $d,
        $bungalow,
        $jour
    );

    // 5. Affichage du devis.
    // Le devis est valide : le bouton de réservation peut apparaître.
    page([
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => [],
            'lignes' => $devis['lignes'],
            'detail' => $devis['detail'],
            'sous_total' => $devis['sous_total'],
            'remise' => $devis['remise'],
            'net' => $devis['net'],
            'taxe' => $devis['taxe'],
            'total' => $devis['total'],
            'acompte' => $devis['acompte'],
            'reservable' => true,
        ],
    ]);
});

/*
|--------------------------------------------------------------------------
| POST /annuler/@id
|--------------------------------------------------------------------------
| Annulation d'une réservation : R13 et R14.
|--------------------------------------------------------------------------
*/

Flight::route('POST /annuler/@id', function ($id): void {
    $d = Flight::request()->data;
    $jour = $d->jour ?? jourDuFormulaire();
    $db = Base::ouvrir();

    // 1. Récupération de la réservation.
    $stmt = $db->prepare("
        SELECT r.*, b.nom AS bungalow
        FROM reservation r
        JOIN bungalow b ON b.id = r.id_bungalow
        WHERE r.id = :id
    ");

    $stmt->execute([
        'id' => $id,
    ]);

    $reservation = $stmt->fetch() ?: null;

    if ($reservation === null) {
        page([
            'resultat' => [
                'erreurs' => ['Réservation inconnue.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => [
                'type' => 'erreur',
                'texte' => 'Réservation inconnue.',
            ],
        ]);

        return;
    }

    // 2. Vérification du statut.
    if ($reservation['statut'] === 'ANNULEE') {
        page([
            'resultat' => [
                'erreurs' => ['Cette réservation est déjà annulée.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => [
                'type' => 'erreur',
                'texte' => 'Cette réservation est déjà annulée.',
            ],
        ]);

        return;
    }

    // 3. Vérification de la date d'annulation.
    if ($reservation['depart'] <= $jour) {
        page([
            'resultat' => [
                'erreurs' => ['Annulation impossible : séjour terminé.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => [
                'type' => 'erreur',
                'texte' => 'Annulation impossible : séjour terminé.',
            ],
        ]);

        return;
    }

    // 4. Calcul de la pénalité : R13 et R14.
    // Si la nuit d'arrivée est en haute saison, les seuils sont doublés.
    $joursAvant = Dates::ecartJours(
        $jour,
        $reservation['arrivee']
    );

    $hauteSaison = Saison::estHaute(
        $reservation['arrivee']
    );

    $facteur = $hauteSaison ? 2 : 1;

    if ($joursAvant >= 14 * $facteur) {
        $pourcentagePenalite = 0;
    } elseif ($joursAvant >= 7 * $facteur) {
        $pourcentagePenalite = 30;
    } elseif ($joursAvant >= 2 * $facteur) {
        $pourcentagePenalite = 70;
    } else {
        $pourcentagePenalite = 100;
    }

    $penalite = intdiv(
        (int) $reservation['net'] * $pourcentagePenalite + 50,
        100
    );

    $remboursement = max(
        0,
        (int) $reservation['verse'] - $penalite
    );

    $resteDue = max(
        0,
        $penalite - (int) $reservation['verse']
    );

    // 5. Mise à jour de la réservation.
    $db->beginTransaction();

    try {
        $stmt = $db->prepare("
            UPDATE reservation
            SET statut = 'ANNULEE',
                penalite = :penalite,
                remboursement = :remboursement,
                annulee_le = :date
            WHERE id = :id
        ");

        $stmt->execute([
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'date' => $jour,
            'id' => (int) $id,
        ]);

        $db->commit();
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $e;
    }

    page([
        'resultat' => [
            'erreurs' => [],
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
        'message' => [
            'type' => 'ok',
            'texte' => 'Annulation effectuée. '
                . 'Pénalité : ' . $penalite . ' Ar, '
                . 'remboursement : ' . $remboursement . ' Ar, '
                . 'reste dû : ' . $resteDue . ' Ar.',
        ],
    ]);
});

/*
|--------------------------------------------------------------------------
| POST /reserver
|--------------------------------------------------------------------------
| Enregistrement sécurisé de la réservation : R15.
|--------------------------------------------------------------------------
*/

Flight::route('POST /reserver', function (): void {
    $d = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $transactionOuverte = false;

    try {
        // 1. Démarrage immédiat de la transaction SQLite.
        // Cela réserve le droit d'écriture avant le contrôle
        // de disponibilité et évite deux réservations simultanées.
        $db->exec('BEGIN IMMEDIATE');
        $transactionOuverte = true;

        // 2. Récupération du bungalow.
        $requete = $db->prepare("
            SELECT id, nom, capacite, prix_base
            FROM bungalow
            WHERE id = :id
        ");

        $requete->execute([
            'id' => $d['id_bungalow'],
        ]);

        $bungalow = $requete->fetch();

        // 3. Validation complète de la demande.
        $erreurs = ValidationDemande::valider(
            $d,
            $bungalow ?: null,
            $jour
        );

        if ($erreurs !== []) {
            $db->exec('ROLLBACK');
            $transactionOuverte = false;

            page([
                'saisie' => $d + ['jour' => $jour],
                'resultat' => [
                    'reservable' => false,
                    'erreurs' => $erreurs,
                    'lignes' => [],
                    'detail' => [],
                ],
            ]);

            return;
        }

        // 4. Vérification du séjour minimal.
        $erreursSejour = SejourMinimal::valider(
            $d['arrivee'],
            $d['depart']
        );

        if ($erreursSejour !== []) {
            $db->exec('ROLLBACK');
            $transactionOuverte = false;

            page([
                'saisie' => $d + ['jour' => $jour],
                'resultat' => [
                    'reservable' => false,
                    'erreurs' => $erreursSejour,
                    'lignes' => [],
                    'detail' => [],
                ],
            ]);

            return;
        }

        // 5. Vérification de disponibilité dans la transaction.
        $disponibilite = new Disponibilite($db);

        $controle = $disponibilite->verifier(
            (int) $d['id_bungalow'],
            $d['arrivee'],
            $d['depart']
        );

        if (!$controle['disponible']) {
            $db->exec('ROLLBACK');
            $transactionOuverte = false;

            page([
                'saisie' => $d + ['jour' => $jour],
                'resultat' => [
                    'reservable' => false,
                    'erreurs' => $controle['erreurs'],
                    'lignes' => [],
                    'detail' => [],
                ],
            ]);

            return;
        }

        // 6. Recalcul du devis côté serveur.
        // On ne fait jamais confiance aux montants envoyés par le formulaire.
        $calculateur = new CalculDevis($db);

        $devis = $calculateur->calculer(
            $d,
            $bungalow,
            $jour
        );

        // 7. Enregistrement de la réservation.
        // Le versement de l'acompte est simulé dans ce projet.
        $insertion = $db->prepare("
            INSERT INTO reservation (
                id_bungalow,
                nom_client,
                email,
                arrivee,
                depart,
                adultes,
                enfants,
                statut,
                net,
                taxe,
                verse,
                cree_le
            ) VALUES (
                :id_bungalow,
                :nom_client,
                :email,
                :arrivee,
                :depart,
                :adultes,
                :enfants,
                'CONFIRMEE',
                :net,
                :taxe,
                :verse,
                :cree_le
            )
        ");

        $insertion->execute([
            'id_bungalow' => (int) $d['id_bungalow'],
            'nom_client' => $d['nom_client'],
            'email' => $d['email'],
            'arrivee' => $d['arrivee'],
            'depart' => $d['depart'],
            'adultes' => (int) $d['adultes'],
            'enfants' => (int) $d['enfants'],
            'net' => (int) $devis['net'],
            'taxe' => (int) $devis['taxe'],
            'verse' => (int) $devis['acompte'],
            'cree_le' => date('Y-m-d H:i:s'),
        ]);

        $idReservation = (int) $db->lastInsertId();

        // 8. Validation définitive de la transaction.
        $db->exec('COMMIT');
        $transactionOuverte = false;

        page([
            'saisie' => [],
            'message' => [
                'type' => 'ok',
                'texte' => 'Réservation confirmée avec succès. '
                    . 'Référence interne : ' . $idReservation
                    . '. Acompte enregistré : '
                    . (int) $devis['acompte'] . ' Ar.',
            ],
        ]);

    } catch (\Throwable $e) {
        // En cas d'erreur, annulation complète de la transaction.
        if ($transactionOuverte) {
            $db->exec('ROLLBACK');
        }

        error_log(
            'Erreur réservation : ' . $e->getMessage()
        );

        page([
            'saisie' => $d + ['jour' => $jour],
            'message' => [
                'type' => 'erreur',
                'texte' => 'Une erreur est survenue pendant la réservation. '
                    . 'Veuillez réessayer.',
            ],
        ]);
    }
});

/*
|--------------------------------------------------------------------------
| DÉMARRAGE DE FLIGHT
|--------------------------------------------------------------------------
*/

Flight::start();

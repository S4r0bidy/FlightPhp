<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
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
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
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

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// Niveau 1 (personne A) : validation de la demande (R1, R3, R4).
// Niveau 2 (personne A) : séjour minimal (R7) et prix des nuits (R5, R6).
Flight::route('POST /devis', function () {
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
        ':id' => $d['id_bungalow'],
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

    // 3. Séjour minimal (R7) et disponibilité (R2), ensemble.
    $disponibilite = new Disponibilite($db);

    $verification = $disponibilite->verifier(
        $d['id_bungalow'],
        $d['arrivee'],
        $d['depart']
    );

    $erreurs = array_merge(
        SejourMinimal::valider($d['arrivee'], $d['depart']),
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
            // La route POST /reserver n'existe pas encore (niveau 3).
            'reservable' => false,
        ],
    ]);
});

// Niveau 3 (personne A) : annulation (R13, R14) et réservation sûre.
// Route : POST /annuler/@id

Flight::route('POST /annuler/@id', function ($id) {
    $d = Flight::request()->data;
    $jour = $d->jour ?? jourDuFormulaire();
    $db = Base::ouvrir();

    // 1. Récupération de la réservation à annuler.
    $stmt = $db->prepare("SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow WHERE r.id = :id");
    $stmt->execute([':id' => $id]);
    $reservation = $stmt->fetch() ?: null;

    if ($reservation === null) {
        page([
            'saisie' => [],
            'resultat' => [
                'erreurs' => ['Réservation inconnue.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    // 2. Vérification : déjà annulée ?
    if ($reservation['statut'] === 'ANNULEE') {
        page([
            'saisie' => [],
            'resultat' => [
                'erreurs' => ['Cette réservation est déjà annulée.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    // 3. Vérification : date d'annulation >= départ ?
    if ($reservation['depart'] <= $jour) {
        page([
            'saisie' => [],
            'resultat' => [
                'erreurs' => ['Annulation impossible : sejour termine.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => ['type' => 'erreur', 'texte' => 'Annulation impossible : sejour termine.'],
        ]);
        return;
    }

    // 4. Calcul de la pénalité (R13, R14).
    // R14 : si la nuit d'arrivée est de haute saison, les seuils sont doublés.
    $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
    $hauteSaison = Saison::estHaute($reservation['arrivee']);
    $facteur = $hauteSaison ? 2 : 1;

    $pourcentagePenalite = 0;
    if ($joursAvant >= 14 * $facteur) {
        $pourcentagePenalite = 0;
    } elseif ($joursAvant >= 7 * $facteur) {
        $pourcentagePenalite = 30;
    } elseif ($joursAvant >= 2 * $facteur) {
        $pourcentagePenalite = 70;
    } else {
        $pourcentagePenalite = 100;
    }
    $penalite = intdiv($reservation['net'] * $pourcentagePenalite + 50, 100);
    $remboursement = max(0, $reservation['verse'] - $penalite);
    $resteDue = max(0, $penalite - $reservation['verse']);

    // 5. Mise à jour logique (R14) : statut -> ANNULEE, enregistrement pénalités et date.
    $db->beginTransaction();
    try {
        $db->prepare("UPDATE reservation SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :date WHERE id = :id")
            ->execute([
                ':penalite' => $penalite,
                ':remboursement' => $remboursement,
                ':date' => $jour,
                ':id' => (int) $id,
            ]);
        $db->commit();
    } catch (\Exception $e) {
        $db->rollBack();
        throw $e;
    }

    page([
        'saisie' => [],
        'resultat' => [
            'erreurs' => [],
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
        'message' => [
            'type' => 'ok',
            'texte' => 'Annulation effectuee. Penalite : ' . $penalite . ' Ar, Remboursement : ' . $remboursement . ' Ar, Reste du : ' . $resteDue . ' Ar.',
        ],
    ]);
});

// Ligne ajoutée pour le niveau 3.
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation
Flight::start();

<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Disponibilité d'un bungalow (niveau 1, personne B) : R2.
 * Deux séjours se chevauchent s'ils ont au moins une nuit en commun.
 * Seules les réservations CONFIRMEE comptent. Les fermetures bloquent
 * comme des réservations, avec les mêmes bornes [debut, fin[.
 */
final class Disponibilite
{
    public function __construct(
        private readonly PDO $db
    ) {
    }

    /**
     * Vérifie si un bungalow est disponible pour une période donnée.
     * Les dates valides et l'existence du bungalow sont contrôlées avant
     * l'appel par ValidationDemande.
     *
     * @return array{disponible: bool, erreurs: list<string>}
     */
    public function verifier(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservation = null
    ): array {
        // Une seule requête : compte les réservations confirmées en conflit
        // et les fermetures en conflit. Deux intervalles [arrivee, depart[
        // et [debut, fin[ se chevauchent si debut < depart et fin > arrivee.
        $sql = "
            SELECT
                (SELECT COUNT(*)
                   FROM reservation
                  WHERE id_bungalow = :id_bungalow
                    AND statut = 'CONFIRMEE'
                    AND arrivee < :depart
                    AND depart > :arrivee"
                . ($idReservation !== null ? ' AND id <> :id_ignoree' : '') . "
                ) AS reservations,
                (SELECT COUNT(*)
                   FROM fermeture
                  WHERE id_bungalow = :id_bungalow_fermeture
                    AND debut < :depart_fermeture
                    AND fin > :arrivee_fermeture
                ) AS fermetures
        ";

        $parametres = [
            'id_bungalow' => $idBungalow,
            'depart' => $depart,
            'arrivee' => $arrivee,
            'id_bungalow_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ];
        if ($idReservation !== null) {
            $parametres['id_ignoree'] = $idReservation;
        }

        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);
        $comptes = $requete->fetch(PDO::FETCH_ASSOC) ?: [];

        $erreurs = [];
        if ((int) ($comptes['reservations'] ?? 0) > 0) {
            $erreurs[] = 'Le bungalow est déjà réservé pour cette période.';
        }
        if ((int) ($comptes['fermetures'] ?? 0) > 0) {
            $erreurs[] = 'Le bungalow est fermé pendant cette période.';
        }

        return [
            'disponible' => $erreurs === [],
            'erreurs' => $erreurs,
        ];
    }
}

<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public function __construct(
        private readonly PDO $db
    ) {
    }

    /**
     * Vérifie si un bungalow est disponible pour une période donnée.
     *
     * @return array{
     *     disponible: bool,
     *     erreurs: list<string>
     * }
     */
    public function verifier(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservation = null
    ): array {
        $erreurs = [];

        // 1. Vérifier l'identifiant du bungalow.
        if ($idBungalow <= 0) {
            $erreurs[] = 'Identifiant de bungalow invalide.';
            return [
                'disponible' => false,
                'erreurs' => $erreurs,
            ];
        }

        // 2. Vérifier que les dates sont valides.
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            $erreurs[] = 'Les dates saisies sont invalides.';
            return [
                'disponible' => false,
                'erreurs' => $erreurs,
            ];
        }

        // 3. Vérifier que le départ est après l'arrivée.
        if ($depart <= $arrivee) {
            $erreurs[] = 'La date de départ doit être après la date d’arrivée.';
            return [
                'disponible' => false,
                'erreurs' => $erreurs,
            ];
        }

        // 4. Vérifier que le bungalow existe.
        $requete = $this->db->prepare(
            'SELECT id FROM bungalow WHERE id = :id'
        );

        $requete->execute(['id' => $idBungalow]);

        if ($requete->fetch() === false) {
            $erreurs[] = 'Le bungalow demandé n’existe pas.';
            return [
                'disponible' => false,
                'erreurs' => $erreurs,
            ];
        }

        // 5. Vérifier les réservations confirmées qui se chevauchent.
        $sql = "
            SELECT COUNT(*)
            FROM reservation
            WHERE id_bungalow = :id_bungalow
              AND statut = 'CONFIRMEE'
              AND arrivee < :depart
              AND depart > :arrivee
        ";

        $parametres = [
            'id_bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ];

        // Permet d'ignorer une réservation précise.
        if ($idReservation !== null) {
            $sql .= ' AND id <> :id_reservation';
            $parametres['id_reservation'] = $idReservation;
        }

        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);

        if ((int) $requete->fetchColumn() > 0) {
            $erreurs[] = 'Le bungalow est déjà réservé pour cette période.';
        }

        // 6. Vérifier les périodes de fermeture.
        $requete = $this->db->prepare("
            SELECT COUNT(*)
            FROM fermeture
            WHERE id_bungalow = :id_bungalow
              AND debut < :depart
              AND fin > :arrivee
        ");

        $requete->execute([
            'id_bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);

        if ((int) $requete->fetchColumn() > 0) {
            $erreurs[] = 'Le bungalow est fermé pendant cette période.';
        }

        // 7. Retourner le résultat.
        return [
            'disponible' => count($erreurs) === 0,
            'erreurs' => $erreurs,
        ];
    }
}

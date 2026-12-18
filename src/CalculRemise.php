<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class CalculRemise
{
    public function __construct(
        private readonly PDO $db
    ) {
    }

    /**
     * Calcule la meilleure remise applicable au séjour.
     *
     * @return array{
     *     type: string,
     *     pourcentage: int,
     *     montant: int,
     *     net: int,
     *     sejours_termines: int
     * }
     */
    public function calculer(
        int $sousTotal,
        int $nombreNuits,
        string $email,
        string $jour,
        bool $hauteSaison
    ): array {
        if ($sousTotal < 0 || $nombreNuits < 0) {
            throw new \InvalidArgumentException(
                'Le sous-total et le nombre de nuits doivent être positifs.'
            );
        }

        // Remise de longue durée (R8).
        $pourcentageDuree = match (true) {
            $nombreNuits >= 14 => 15,
            $nombreNuits >= 7 => 10,
            default => 0,
        };

        // Nombre de séjours terminés du client.
        $sejoursTermines = $this->compterSejoursTermines($email, $jour);

        // Remise de fidélité (R9).
        // Elle est désactivée si le séjour demandé contient
        // au moins une nuit de haute saison.
        $pourcentageFidelite = 0;

        if (!$hauteSaison) {
            $pourcentageFidelite = match (true) {
                $sejoursTermines >= 5 => 8,
                $sejoursTermines >= 2 => 5,
                default => 0,
            };
        }

        // Non-cumul des remises (R10).
        // En cas d'égalité, la durée est prioritaire.
        if ($pourcentageDuree >= $pourcentageFidelite) {
            $type = $pourcentageDuree > 0 ? 'Longue durée' : 'Aucune';
            $pourcentage = $pourcentageDuree;
        } else {
            $type = 'Fidélité';
            $pourcentage = $pourcentageFidelite;
        }

        // Arrondi à l'ariary le plus proche, 0,5 vers le haut.
        $montantRemise = intdiv(
            ($sousTotal * $pourcentage) + 50,
            100
        );

        return [
            'type' => $type,
            'pourcentage' => $pourcentage,
            'montant' => $montantRemise,
            'net' => $sousTotal - $montantRemise,
            'sejours_termines' => $sejoursTermines,
        ];
    }

    /**
     * Compte les séjours terminés du client.
     *
     * Un séjour est terminé si :
     * - son statut est CONFIRMEE ;
     * - sa date de départ est inférieure ou égale au jour simulé.
     *
     * Les réservations annulées et futures sont exclues.
     */
    private function compterSejoursTermines(
        string $email,
        string $jour
    ): int {
        $email = trim($email);

        if ($email === '') {
            return 0;
        }

        $requete = $this->db->prepare("
            SELECT COUNT(*)
            FROM reservation
            WHERE statut = 'CONFIRMEE'
              AND depart <= :jour
              AND LOWER(TRIM(email)) = LOWER(TRIM(:email))
        ");

        $requete->execute([
            'jour' => $jour,
            'email' => $email,
        ]);

        return (int) $requete->fetchColumn();
    }
}

<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class CalculDevis
{
    public function __construct(
        private readonly PDO $db
    ) {
    }

    /**
     * Calcule le devis complet d'un séjour.
     *
     * @return array{
     *     lignes: list<array{0: string, 1: string|int}>,
     *     detail: list<array{0: string, 1: int}>,
     *     sous_total: int,
     *     remise: int,
     *     net: int,
     *     taxe: int,
     *     total: int,
     *     acompte: int
     * }
     */
    public function calculer(
        array $demande,
        array $bungalow,
        string $jour
    ): array {
        // 1. Calcul des prix de chaque nuit.
        $prixNuits = PrixNuits::prixNuits(
            (int) $bungalow['prix_base'],
            $demande['arrivee'],
            $demande['depart']
        );

        $detail = [];
        $sousTotal = 0;

        foreach ($prixNuits as $nuit => $prix) {
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        $nombreNuits = count($prixNuits);

        // 2. Détection automatique de la haute saison.
        $hauteSaison = $this->contientHauteSaison(
            $demande['arrivee'],
            $demande['depart']
        );

        // 3. Calcul de la meilleure remise.
        $calculRemise = new CalculRemise($this->db);

        $remise = $calculRemise->calculer(
            $sousTotal,
            $nombreNuits,
            $demande['email'],
            $jour,
            $hauteSaison
        );

        // 4. Calcul de la taxe de séjour.
        $taxe = CalculTaxe::calculer(
            (int) $demande['adultes'],
            $nombreNuits
        );

        // 5. Calcul du total.
        $total = $remise['net'] + $taxe;

        // 6. Calcul de l'acompte.
        $acompte = CalculAcompte::calculer(
            $remise['net'],
            $jour,
            $demande['arrivee']
        );

        // 7. Préparation des lignes destinées à l'affichage.
        $lignes = [
            ['Nombre de nuits', $nombreNuits . ' nuit(s)'],
            ['Sous-total', $sousTotal],
            [
                'Remise (' . $remise['type'] . ' - '
                . $remise['pourcentage'] . '%)',
                $remise['montant'],
            ],
            ['Net après remise', $remise['net']],
            ['Taxe de séjour', $taxe],
            ['Total', $total],
            ['Acompte à verser', $acompte],
        ];

        return [
            'lignes' => $lignes,
            'detail' => $detail,
            'sous_total' => $sousTotal,
            'remise' => $remise['montant'],
            'net' => $remise['net'],
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }

    /**
     * Vérifie si le séjour contient au moins une nuit de haute saison.
     */
    private function contientHauteSaison(
        string $arrivee,
        string $depart
    ): bool {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (Saison::estHaute($nuit)) {
                return true;
            }
        }

        return false;
    }
}

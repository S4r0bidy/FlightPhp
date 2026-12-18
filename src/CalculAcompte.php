<?php

declare(strict_types=1);

namespace Bungalows;

final class CalculAcompte
{
    public const POURCENTAGE = 30;
    public const DELAI_PAIEMENT_INTEGRAL = 7;
    public const MULTIPLE_ARRONDI = 1000;

    public static function calculer(
        int $net,
        string $jour,
        string $arrivee
    ): int {
        if ($net < 0) {
            throw new \InvalidArgumentException(
                'Le montant net ne peut pas être négatif.'
            );
        }

        $joursAvantArrivee = Dates::ecartJours(
            $jour,
            $arrivee
        );

        // Arrivée dans moins de 7 jours :
        // paiement intégral.
        if ($joursAvantArrivee < self::DELAI_PAIEMENT_INTEGRAL) {
            return $net;
        }

        // 30 % du net, arrondi au millier supérieur.
        $montant = intdiv(
            $net * self::POURCENTAGE + 99999,
            100000
        ) * self::MULTIPLE_ARRONDI;

        return min($montant, $net);
    }
}

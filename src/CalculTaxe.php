<?php

declare(strict_types=1);

namespace Bungalows;

final class CalculTaxe
{
    public const TAXE_PAR_ADULTE = 2000;
    public const MAX_NUITS_TAXABLES = 7;

    public static function calculer(
        int $adultes,
        int $nombreNuits
    ): int {
        if ($adultes < 0 || $nombreNuits < 0) {
            throw new \InvalidArgumentException(
                'Les adultes et les nuits doivent être positifs.'
            );
        }

        $nuitsTaxables = min(
            $nombreNuits,
            self::MAX_NUITS_TAXABLES
        );

        return $adultes * self::TAXE_PAR_ADULTE * $nuitsTaxables;
    }
}

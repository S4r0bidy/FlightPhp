<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Séjour minimal (niveau 2, personne A) : R7.
 * 5 nuits si au moins une nuit tombe du 24 décembre au 1er janvier (inclus).
 * Sinon 3 nuits si au moins une nuit est de haute saison. Sinon 1 nuit.
 */
final class SejourMinimal
{
    public const NUITS_FETES = 5;
    public const NUITS_HAUTE_SAISON = 3;

    /** Nombre minimal de nuits pour le séjour (le plus fort des trois cas). */
    public static function nuitsMinimales(string $arrivee, string $depart): int
    {
        $minimum = 1;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (self::estNuitDeFetes($nuit)) {
                return self::NUITS_FETES;
            }
            if (Saison::estHaute($nuit)) {
                $minimum = self::NUITS_HAUTE_SAISON;
            }
        }
        return $minimum;
    }

    /** Vrai si la nuit tombe entre le 24 décembre et le 1er janvier (inclus). */
    public static function estNuitDeFetes(string $nuit): bool
    {
        $jour = substr($nuit, 5); // MM-JJ
        return $jour >= '12-24' || $jour <= '01-01';
    }

    /**
     * Retourne la liste des refus (vide si le séjour est assez long).
     *
     * @return list<string>
     */
    public static function valider(string $arrivee, string $depart): array
    {
        $minimum = self::nuitsMinimales($arrivee, $depart);
        $nuits = count(Dates::nuits($arrivee, $depart));
        if ($nuits < $minimum) {
            return [
                "Le séjour est trop court : $nuits nuit(s) demandée(s), " .
                "$minimum nuit(s) minimum pour cette période.",
            ];
        }
        return [];
    }
}

<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Saison d'une nuit (niveau 2, personne A) : R5.
 * Le coefficient est un pourcentage : haute 150, moyenne 120, basse 100.
 * Les bornes sont incluses, en mois-jour (AAAA-MM-JJ).
 */
final class Saison
{
    public const HAUTE = 150;
    public const MOYENNE = 120;
    public const BASSE = 100;

    /** Coefficient de saison d'une nuit (date du soir, AAAA-MM-JJ). */
    public static function coefficient(string $nuit): int
    {
        $jour = substr($nuit, 5); // MM-JJ

        // Haute : 15 juillet → 15 septembre, 15 décembre → 5 janvier.
        if (($jour >= '07-15' && $jour <= '09-15') || $jour >= '12-15' || $jour <= '01-05') {
            return self::HAUTE;
        }
        // Moyenne : 1er mai → 14 juillet, 16 septembre → 30 novembre.
        if (($jour >= '05-01' && $jour <= '07-14') || ($jour >= '09-16' && $jour <= '11-30')) {
            return self::MOYENNE;
        }
        // Basse : le reste (6 janvier → 30 avril, 1er → 14 décembre).
        return self::BASSE;
    }

    /** Vrai si la nuit est de haute saison. */
    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }
}

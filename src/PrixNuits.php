<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Prix d'une nuit (niveau 2, personne A) : R5 et R6.
 * Les nuits du vendredi et du samedi sont majorées de 20 %.
 * La majoration week-end se multiplie avec la saison.
 */
final class PrixNuits
{
    public const WEEK_END = 120;

    /** Vrai si la nuit tombe un vendredi ou un samedi. */
    public static function estWeekEnd(string $nuit): bool
    {
        $jourSemaine = (int) Dates::lire($nuit)->format('N'); // 1 = lundi … 7 = dimanche
        return $jourSemaine === 6 || $jourSemaine === 7;
    }

    /**
     * Prix d'une nuit : base × saison% × week-end% / 10 000,
     * arrondi à l'ariary le plus proche (0,5 vers le haut).
     */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = Saison::coefficient($nuit);
        $weekEnd = self::estWeekEnd($nuit) ? self::WEEK_END : 100;

        return intdiv($prixBase * $saison * $weekEnd + 5000, 10000);
    }

    /**
     * Prix de chaque nuit d'un séjour, de l'arrivée (incluse) au départ (exclu).
     *
     * @return array<string, int> nuit (AAAA-MM-JJ) => prix en ariary
     */
    public static function prixNuits(int $prixBase, string $arrivee, string $depart): array
    {
        $prix = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $prix[$nuit] = self::prixNuit($prixBase, $nuit);
        }
        return $prix;
    }
}

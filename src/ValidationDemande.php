<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Validation d'une demande de séjour (niveau 1, personne A) :
 * R1 (dates), R3 (capacité), R4 (durée et au moins un adulte).
 */
final class ValidationDemande
{
    /** R4 : durée maximale d'un séjour, en nuits. */
    public const NUITES_MAX = 30;

    /**
     * Retourne la liste des refus, vide si la demande est valide.
     * Si une date est invalide, seuls les refus de date sont retournés.
     *
     * @param array{id_bungalow:int,arrivee:string,depart:string,adultes:int,enfants:int} $demande
     * @param array{id:int,nom:string,capacite:int,prix_base:int}|null $bungalow
     * @return list<string>
     */
    public static function valider(array $demande, ?array $bungalow, string $jour): array
    {
        $erreursDates = self::validerDates($demande['arrivee'], $demande['depart'], $jour);
        if ($erreursDates !== []) {
            return $erreursDates;
        }

        if ($bungalow === null) {
            return ['Bungalow inexistant (n° ' . $demande['id_bungalow'] . ').'];
        }

        return array_merge(
            self::validerDureeEtAdultes($demande['arrivee'], $demande['depart'], $demande['adultes']),
            self::validerCapacite($demande['adultes'], $demande['enfants'], $bungalow)
        );
    }

    /**
     * R1 : dates réelles au format AAAA-MM-JJ, arrivée pas dans le passé,
     * départ strictement après l'arrivée.
     *
     * @return list<string>
     */
    public static function validerDates(string $arrivee, string $depart, string $jour): array
    {
        $erreurs = [];
        if (Dates::lire($arrivee) === null) {
            $erreurs[] = "Date d'arrivée invalide (format AAAA-MM-JJ, date existante).";
        }
        if (Dates::lire($depart) === null) {
            $erreurs[] = 'Date de départ invalide (format AAAA-MM-JJ, date existante).';
        }
        if ($erreurs !== []) {
            return $erreurs;
        }

        if ($arrivee < $jour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé ($arrivee avant $jour).";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        }
        return $erreurs;
    }

    /**
     * R4 : 30 nuits au plus, au moins un adulte.
     *
     * @return list<string>
     */
    public static function validerDureeEtAdultes(string $arrivee, string $depart, int $adultes): array
    {
        $erreurs = [];
        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits > self::NUITES_MAX) {
            $erreurs[] = 'Le séjour ne peut pas dépasser ' . self::NUITES_MAX . " nuits ($nuits nuits demandées).";
        }
        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        return $erreurs;
    }

    /**
     * R3 : adultes + enfants/2 (arrondi à l'entier supérieur) ne dépasse pas la capacité.
     * Deux enfants occupent une place.
     *
     * @param array{id:int,nom:string,capacite:int,prix_base:int} $bungalow
     * @return list<string>
     */
    public static function validerCapacite(int $adultes, int $enfants, array $bungalow): array
    {
        $places = $adultes + intdiv(max(0, $enfants) + 1, 2);
        if ($places > $bungalow['capacite']) {
            return [
                "Capacité dépassée : $places place(s) demandée(s) pour " .
                $bungalow['capacite'] . ' place(s) disponibles (' . $bungalow['nom'] . ').',
            ];
        }
        return [];
    }
}

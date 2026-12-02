<?php

namespace App\Support;

/** Petits formatages pour les vues. */
final class Format
{
    /** 12.375 → « 12,38 » ; null → « — » */
    public static function nombre(?float $x, int $decimales = 2): string
    {
        if ($x === null || is_nan($x)) {
            return '—';
        }
        $texte = number_format($x, $decimales, ',', ' ');

        return str_contains($texte, ',') ? rtrim(rtrim($texte, '0'), ',') : $texte;
    }

    public static function pourcent(?float $part): string
    {
        return $part === null ? '—' : self::nombre($part * 100, 0).' %';
    }

    public static function ecart(?float $d): string
    {
        return $d === null ? '—' : ($d >= 0 ? '+' : '−').self::nombre(abs($d));
    }

    /** Statut affiché à côté d'une note ou à sa place. */
    public static function statut(?string $statut): string
    {
        return match ($statut) {
            null, 'note' => '',
            'vide' => '—',
            default => $statut,
        };
    }

    /** Position en % sur une échelle de 0 à 20 (barres de répartition). */
    public static function surVingt(float $x): string
    {
        return number_format(max(0, min(20, $x)) / 20 * 100, 2, '.', '');
    }
}

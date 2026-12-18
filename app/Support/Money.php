<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Montants en plus petite unité de leur devise (entiers) : franc pour le GNF,
 * centime pour l'EUR. Pas de flottant pour stocker ni additionner.
 */
final class Money
{
    /** Devises proposées dans les formulaires. */
    public const CURRENCIES = [
        'GNF' => 'GNF — franc guinéen',
        'EUR' => 'EUR — euro',
        'USD' => 'USD — dollar américain',
        'XOF' => 'XOF — franc CFA (UEMOA)',
        'GBP' => 'GBP — livre sterling',
        'CHF' => 'CHF — franc suisse',
        'CAD' => 'CAD — dollar canadien',
    ];

    /** Devises sans subdivision (ISO 4217). */
    private const ZERO_DECIMAL = ['GNF', 'XOF', 'XAF', 'JPY', 'KRW', 'RWF', 'BIF', 'KMF', 'DJF', 'VND'];

    public static function decimals(string $currency): int
    {
        return in_array(strtoupper($currency), self::ZERO_DECIMAL, true) ? 0 : 2;
    }

    /** Montant saisi (unités principales, « 1 250,50 » ou 1250.5) → plus petite unité. */
    /** Plus petite quantité saisissable : 1 GNF, 0,01 EUR. Sert de pas et de minimum aux champs. */
    public static function smallest(string $currency): float|int
    {
        $decimals = self::decimals($currency);

        return $decimals === 0 ? 1 : 10 ** -$decimals;
    }

    public static function toMinor(float|int|string|null $major, string $currency): int
    {
        if ($major === null || $major === '') {
            return 0;
        }

        if (is_string($major)) {
            $major = (float) str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], $major);
        }

        return (int) round($major * 10 ** self::decimals($currency));
    }

    public static function toMajor(int $minor, string $currency): float|int
    {
        $decimals = self::decimals($currency);

        return $decimals === 0 ? $minor : $minor / 10 ** $decimals;
    }

    /** « 1 250,50 EUR », « 2 000 000 GNF ». */
    public static function format(int $minor, string $currency, bool $withCurrency = true): string
    {
        $decimals = self::decimals($currency);
        $text = number_format(self::toMajor($minor, $currency), $decimals, ',', ' ');

        return $withCurrency ? $text.' '.strtoupper($currency) : $text;
    }

    /**
     * Convertit un montant d'une devise vers une autre avec un taux exprimé en
     * unités de la devise cible pour 1 unité de la devise d'origine.
     */
    public static function convert(int $minor, string $from, string $to, float|string $rate): int
    {
        if (strtoupper($from) === strtoupper($to)) {
            return $minor;
        }

        return (int) round(self::toMajor($minor, $from) * (float) $rate * 10 ** self::decimals($to));
    }

    /**
     * Taux lisible dans le sens le plus parlant (« 1 EUR = 9 450 GNF »).
     */
    public static function describeRate(float|string $rate, string $from, string $to): string
    {
        $rate = (float) $rate;

        if ($rate <= 0 || strtoupper($from) === strtoupper($to)) {
            return 'Même devise';
        }

        if ($rate >= 1) {
            return '1 '.$from.' = '.self::number($rate).' '.$to;
        }

        return '1 '.$to.' = '.self::number(1 / $rate).' '.$from;
    }

    private static function number(float $value): string
    {
        $decimals = $value >= 100 ? 2 : 6;

        return rtrim(rtrim(number_format($value, $decimals, ',', ' '), '0'), ',');
    }
}

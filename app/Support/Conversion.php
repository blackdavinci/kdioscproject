<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\RateSource;
use App\Models\Organization;
use App\Models\Project;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Fige la conversion d'une opération vers la devise du projet (RM-09) et
 * ramène un montant dans la devise de l'organisation (seuils, accueil).
 */
final class Conversion
{
    /**
     * @param  float|int|string|null  $manualRate  taux saisi « 1 devise du projet = X devise d'origine », ou null
     * @return array{amount: int, rate: float, rate_date: string, rate_source: RateSource}
     */
    public static function freeze(Project $project, string $currency, int $originalMinor, Carbon|string $date, float|int|string|null $manualRate = null, string $field = 'rate'): array
    {
        $date = Carbon::parse($date)->startOfDay();
        $currency = strtoupper($currency);

        if ($currency === $project->currency) {
            return ['amount' => $originalMinor, 'rate' => 1.0, 'rate_date' => $date->toDateString(), 'rate_source' => RateSource::Identique];
        }

        if (filled($manualRate)) {
            $inverse = (float) str_replace([' ', ','], ['', '.'], (string) $manualRate);

            if ($inverse <= 0) {
                throw ValidationException::withMessages([$field => 'Le taux doit être positif.']);
            }

            $rate = 1 / $inverse;

            return [
                'amount' => Money::convert($originalMinor, $currency, $project->currency, $rate),
                'rate' => $rate,
                'rate_date' => $date->toDateString(),
                'rate_source' => RateSource::Saisi,
            ];
        }

        $quote = RateResolver::forProject($project, $currency, $date);

        if (! $quote instanceof RateQuote) {
            throw ValidationException::withMessages([$field => 'Aucun taux '.$currency.' → '.$project->currency.' trouvé pour cette date : saisissez le taux.']);
        }

        return [
            'amount' => Money::convert($originalMinor, $currency, $project->currency, $quote->rate),
            'rate' => $quote->rate,
            'rate_date' => $quote->date->toDateString(),
            'rate_source' => $quote->source,
        ];
    }

    /**
     * Montant ramené dans la devise de l'organisation, ou null si aucun taux
     * de référence ne le permet.
     */
    public static function toOrganization(int $minor, string $currency, Organization $organization, Carbon|string|null $date = null): ?int
    {
        $target = $organization->currency ?: 'GNF';

        if (strtoupper($currency) === strtoupper($target)) {
            return $minor;
        }

        $quote = RateResolver::reference($organization->id, $currency, $target, $date ?? now());

        if (! $quote instanceof RateQuote) {
            $quote = RateResolver::latestReference($organization->id, $currency, $target, $date ?? now());
        }

        return $quote instanceof RateQuote ? Money::convert($minor, $currency, $target, $quote->rate) : null;
    }

    /** Taux à proposer dans un formulaire, dans le sens « 1 devise du projet = X devise d'origine ». */
    public static function suggestion(Project $project, string $currency, Carbon|string $date): ?string
    {
        $quote = RateResolver::forProject($project, $currency, $date);

        if (! $quote instanceof RateQuote || $quote->rate <= 0) {
            return null;
        }

        return Money::describeRate($quote->rate, $currency, $project->currency).' · '.$quote->detail;
    }
}

<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\RateMethod;
use App\Enums\RateSource;
use App\Models\ExchangeRate;
use App\Models\FundTransfer;
use App\Models\Project;
use Illuminate\Support\Carbon;

/**
 * Trouve le taux à figer sur une opération selon la méthode du projet
 * (CDC v2.5 §6.6) : taux du dernier transfert reçu (par défaut), taux
 * mensuel de référence, ou taux saisi. Renvoie null quand il faut saisir.
 */
final class RateResolver
{
    public static function forProject(Project $project, string $from, Carbon|string $date): ?RateQuote
    {
        $date = Carbon::parse($date)->startOfDay();
        $to = $project->currency;

        if (strtoupper($from) === strtoupper($to)) {
            return new RateQuote(1.0, $date, RateSource::Identique, 'Même devise que le projet');
        }

        return match ($project->rate_method) {
            RateMethod::Transfert => self::fromTransfer($project, $from, $date) ?? self::reference($project->organization_id, $from, $to, $date),
            RateMethod::Reference => self::reference($project->organization_id, $from, $to, $date),
            RateMethod::Saisi => null,
        };
    }

    /** Dernier transfert reçu sur le projet, crédité dans la devise $from, à la date ou avant. */
    public static function fromTransfer(Project $project, string $from, Carbon $date): ?RateQuote
    {
        $transfer = FundTransfer::query()
            ->where('project_id', $project->id)
            ->where('local_currency', strtoupper($from))
            ->whereDate('received_on', '<=', $date)
            ->orderByDesc('received_on')
            ->first();

        $rate = $transfer?->rate($project->currency);

        if (! $transfer instanceof FundTransfer || $rate === null) {
            return null;
        }

        return new RateQuote(
            $rate,
            $transfer->received_on,
            RateSource::Transfert,
            'Transfert reçu le '.$transfer->received_on->format('d/m/Y').($transfer->reference ? ' ('.$transfer->reference.')' : ''),
        );
    }

    /**
     * Taux mensuel de référence du mois de $date, dans un sens ou dans l'autre.
     */
    public static function reference(string $organizationId, string $from, string $to, Carbon|string $date): ?RateQuote
    {
        $month = Carbon::parse($date)->startOfMonth()->toDateString();
        $from = strtoupper($from);
        $to = strtoupper($to);

        $rows = ExchangeRate::query()
            ->withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereDate('month', $month)
            ->where(fn ($q) => $q
                ->where(fn ($d) => $d->where('base_currency', $from)->where('quote_currency', $to))
                ->orWhere(fn ($i) => $i->where('base_currency', $to)->where('quote_currency', $from)))
            ->get();

        foreach ($rows as $row) {
            $value = (float) $row->rate;

            if ($value <= 0) {
                continue;
            }

            $rate = $row->base_currency === $from ? $value : 1 / $value;

            return new RateQuote(
                $rate,
                $row->month,
                RateSource::Reference,
                'Taux de référence de '.$row->month->translatedFormat('F Y').($row->source ? ' ('.$row->source.')' : ''),
            );
        }

        return null;
    }

    /** Taux de référence le plus récent jusqu'au mois de $date (accueil, seuils). */
    public static function latestReference(string $organizationId, string $from, string $to, Carbon|string $date): ?RateQuote
    {
        $months = ExchangeRate::query()
            ->withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereDate('month', '<=', Carbon::parse($date)->startOfMonth())
            ->where(fn ($q) => $q
                ->where(fn ($d) => $d->where('base_currency', strtoupper($from))->where('quote_currency', strtoupper($to)))
                ->orWhere(fn ($i) => $i->where('base_currency', strtoupper($to))->where('quote_currency', strtoupper($from))))
            ->orderByDesc('month')
            ->pluck('month');

        $month = $months->first();

        return $month === null ? null : self::reference($organizationId, $from, $to, $month);
    }
}

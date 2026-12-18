<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\Project;
use App\Support\Money;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Champ de montant : saisi en unités de sa devise (« 1 250,50 »), stocké en
 * plus petite unité (entier). La devise est donnée par une closure, en
 * général celle du projet choisi dans le formulaire. Le pas et le minimum
 * suivent les décimales de la devise (1 GNF, 0,01 EUR).
 */
final class MoneyField
{
    /**
     * @param  Closure(Get): string  $currency
     */
    public static function make(string $name, string $label, Closure $currency, bool $positive = true): TextInput
    {
        return TextInput::make($name)
            ->label(fn (Get $get): string => $label.' ('.$currency($get).')')
            ->numeric()
            ->step(fn (Get $get): string => (string) Money::smallest($currency($get)))
            ->minValue(fn (Get $get): float|int => $positive ? Money::smallest($currency($get)) : 0)
            ->formatStateUsing(fn ($state, Get $get) => is_numeric($state) ? Money::toMajor((int) $state, $currency($get)) : $state)
            ->dehydrateStateUsing(fn ($state, Get $get): int => Money::toMinor($state, $currency($get)));
    }

    /**
     * Devise du projet dont l'identifiant est dans le champ $path.
     *
     * @return Closure(Get): string
     */
    public static function projectCurrency(string $path = 'project_id'): Closure
    {
        return function (Get $get) use ($path): string {
            $id = $get($path);

            return (filled($id) ? Project::query()->whereKey($id)->value('currency') : null) ?? 'GNF';
        };
    }
}

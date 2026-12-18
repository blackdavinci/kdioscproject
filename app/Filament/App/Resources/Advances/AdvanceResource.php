<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances;

use App\Actions\Advances\AdvanceWorkflow;
use App\Enums\AdvanceStatus;
use App\Filament\App\Resources\Advances\Pages\CreateAdvance;
use App\Filament\App\Resources\Advances\Pages\EditAdvance;
use App\Filament\App\Resources\Advances\Pages\ListAdvances;
use App\Filament\App\Resources\Advances\Pages\ViewAdvance;
use App\Filament\App\Resources\Advances\Schemas\AdvanceForm;
use App\Filament\App\Resources\Advances\Schemas\AdvanceInfolist;
use App\Filament\App\Resources\Advances\Tables\AdvancesTable;
use App\Models\Advance;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Avances aux agents (CDC v2.5 §6.6, version simple du MVP 1).
 */
class AdvanceResource extends Resource
{
    protected static ?string $model = Advance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'avance';

    protected static ?string $pluralModelLabel = 'avances';

    protected static ?string $navigationLabel = 'Avances aux agents';

    protected static string|UnitEnum|null $navigationGroup = 'Budget';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'purpose';

    public static function form(Schema $schema): Schema
    {
        return AdvanceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AdvanceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdvancesTable::configure($table);
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->hasRole('bailleur');
    }

    /**
     * Le service financier voit tout ; les autres voient leurs avances, celles
     * qu'ils ont demandées et celles des projets dont ils sont membres.
     *
     * @return Builder<Advance>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Advance> $query */
        $query = parent::getEloquentQuery();
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if (AdvanceWorkflow::isFinance($user)) {
            return $query;
        }

        return $query->where(fn (Builder $q): Builder => $q
            ->where('beneficiary_id', $user->id)
            ->orWhere('requested_by', $user->id)
            ->orWhereHas('project.members', fn (Builder $m): Builder => $m->where('user_id', $user->id)));
    }

    /** Une demande se corrige tant qu'elle n'est pas traitée, par son auteur ou l'admin. */
    public static function canEdit(Model $record): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && $record instanceof Advance
            && $record->status === AdvanceStatus::Demandee
            && ($record->requested_by === $user->id || $user->hasRole('admin'));
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdvances::route('/'),
            'create' => CreateAdvance::route('/create'),
            'view' => ViewAdvance::route('/{record}'),
            'edit' => EditAdvance::route('/{record}/edit'),
        ];
    }
}

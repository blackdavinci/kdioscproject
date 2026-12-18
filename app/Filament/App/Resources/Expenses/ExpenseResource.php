<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses;

use App\Filament\App\Resources\Expenses\Pages\CreateExpense;
use App\Filament\App\Resources\Expenses\Pages\EditExpense;
use App\Filament\App\Resources\Expenses\Pages\ListExpenses;
use App\Filament\App\Resources\Expenses\Pages\ViewExpense;
use App\Filament\App\Resources\Expenses\Schemas\ExpenseForm;
use App\Filament\App\Resources\Expenses\Schemas\ExpenseInfolist;
use App\Filament\App\Resources\Expenses\Tables\ExpensesTable;
use App\Models\Expense;
use App\Models\Project;
use App\Models\User;
use App\Support\Conversion;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $modelLabel = 'dépense';

    protected static ?string $pluralModelLabel = 'dépenses';

    protected static ?string $navigationLabel = 'Dépenses';

    protected static string|UnitEnum|null $navigationGroup = 'Budget';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return ExpenseForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ExpenseInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExpensesTable::configure($table);
    }

    /** Tout membre d'un projet peut demander une dépense (CDC v2.5 §6.6) ; le bailleur n'y accède pas. */
    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->hasRole('bailleur');
    }

    public static function seesAllExpenses(?User $user = null): bool
    {
        $user ??= Filament::auth()->user();

        return $user instanceof User && $user->hasAnyRole(['admin', 'responsable_financier']);
    }

    /**
     * L'admin et le responsable financier voient tout ; les autres voient les
     * dépenses des projets dont ils sont membres et celles qu'ils ont demandées.
     *
     * @return Builder<Expense>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Expense> $query */
        $query = parent::getEloquentQuery();
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if (static::seesAllExpenses($user)) {
            return $query;
        }

        return $query->where(fn (Builder $q): Builder => $q->where('recorded_by', $user->id)
            ->orWhereHas('project.members', fn (Builder $m): Builder => $m->where('user_id', $user->id)));
    }

    /**
     * Fige la contre-valeur en devise du projet et le taux (RM-09) à partir
     * du montant d'origine saisi.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function freezeConversion(array $data): array
    {
        $project = Project::query()->whereKey($data['project_id'])->firstOrFail();
        $manual = $data['manual_rate'] ?? null;
        unset($data['manual_rate']);

        return [...$data, ...Conversion::freeze(
            $project,
            (string) $data['original_currency'],
            (int) $data['original_amount'],
            $data['spent_on'],
            is_numeric($manual) ? $manual : null,
            'data.manual_rate',
        )];
    }

    /** Une demande se corrige tant qu'elle n'est pas traitée, par son auteur ou l'admin. */
    public static function canEdit(Model $record): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && $record instanceof Expense
            && $record->isPending()
            && ($record->recorded_by === $user->id || $user->hasRole('admin'));
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpenses::route('/'),
            'create' => CreateExpense::route('/create'),
            'view' => ViewExpense::route('/{record}'),
            'edit' => EditExpense::route('/{record}/edit'),
        ];
    }
}

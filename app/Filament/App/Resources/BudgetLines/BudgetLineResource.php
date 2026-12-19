<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetLines;

use App\Filament\App\Resources\BudgetLines\Pages\CreateBudgetLine;
use App\Filament\App\Resources\BudgetLines\Pages\EditBudgetLine;
use App\Filament\App\Resources\BudgetLines\Pages\ListBudgetLines;
use App\Filament\App\Resources\BudgetLines\Pages\ViewBudgetLine;
use App\Filament\App\Resources\BudgetLines\Schemas\BudgetLineForm;
use App\Filament\App\Resources\BudgetLines\Schemas\BudgetLineInfolist;
use App\Filament\App\Resources\BudgetLines\Tables\BudgetLinesTable;
use App\Models\BudgetLine;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class BudgetLineResource extends Resource
{
    protected static ?string $model = BudgetLine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'ligne budgétaire';

    protected static ?string $pluralModelLabel = 'lignes budgétaires';

    protected static ?string $navigationLabel = 'Lignes du budget';

    protected static string|UnitEnum|null $navigationGroup = 'Budget';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return BudgetLineForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BudgetLineInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BudgetLinesTable::configure($table);
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasAnyRole(['admin', 'responsable_financier', 'chef_projet']);
    }

    /** Une ligne d'un budget versionné ne se supprime pas : on met son montant à zéro dans une révision. */
    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        $response = parent::getDeleteAuthorizationResponse($record);

        if ($response->denied() || ! $record instanceof BudgetLine) {
            return $response;
        }

        if ($record->project?->budgetIsVersioned() ?? false) {
            return Response::deny('Ligne d’un budget versionné : mettez son montant à zéro dans une révision.');
        }

        return $record->expenses()->exists()
            ? Response::deny('Des dépenses sont imputées sur cette ligne.')
            : Response::allow();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBudgetLines::route('/'),
            'create' => CreateBudgetLine::route('/create'),
            'view' => ViewBudgetLine::route('/{record}'),
            'edit' => EditBudgetLine::route('/{record}/edit'),
        ];
    }
}

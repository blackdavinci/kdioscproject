<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans;

use App\Filament\App\Resources\AnnualPlans\Pages\AnnualPlanYear;
use App\Filament\App\Resources\AnnualPlans\Pages\CreateAnnualPlan;
use App\Filament\App\Resources\AnnualPlans\Pages\EditAnnualPlan;
use App\Filament\App\Resources\AnnualPlans\Pages\ListAnnualPlans;
use App\Filament\App\Resources\AnnualPlans\Pages\ViewAnnualPlan;
use App\Filament\App\Resources\AnnualPlans\RelationManagers\ObjectivesRelationManager;
use App\Filament\App\Resources\AnnualPlans\Schemas\AnnualPlanForm;
use App\Filament\App\Resources\AnnualPlans\Schemas\AnnualPlanInfolist;
use App\Filament\App\Resources\AnnualPlans\Tables\AnnualPlansTable;
use App\Filament\App\Support\OrganizationAccess;
use App\Models\AnnualPlan;
use App\Models\Organization;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Plan de travail annuel de l'organisation (CDC v2.5 §6.2) : objectifs de
 * l'année et vue consolidée des activités, projets compris.
 */
class AnnualPlanResource extends Resource
{
    protected static ?string $model = AnnualPlan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?string $modelLabel = 'plan annuel';

    protected static ?string $pluralModelLabel = 'plans annuels';

    protected static ?string $navigationLabel = 'Plan de l’année';

    protected static string|UnitEnum|null $navigationGroup = 'Mon organisation';

    protected static ?int $navigationSort = 0;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $breadcrumb = 'Plan de l’année';

    public static function canAccess(): bool
    {
        return OrganizationAccess::canView();
    }

    public static function canCreate(): bool
    {
        return OrganizationAccess::canManage();
    }

    /** Un plan validé ne se modifie plus : il faut d'abord le repasser en préparation. */
    public static function canEdit(Model $record): bool
    {
        return OrganizationAccess::canManage() && $record instanceof AnnualPlan && ! $record->isValidated();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function fiscalYearStart(): int
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Organization ? (int) ($tenant->fiscal_year_start ?: 1) : 1;
    }

    /** Année de début de l'exercice en cours. */
    public static function currentYear(): int
    {
        $start = static::fiscalYearStart();

        return now()->month >= $start ? now()->year : now()->year - 1;
    }

    public static function form(Schema $schema): Schema
    {
        return AnnualPlanForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AnnualPlanInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AnnualPlansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ObjectivesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnnualPlans::route('/'),
            'create' => CreateAnnualPlan::route('/create'),
            'view' => ViewAnnualPlan::route('/{record}'),
            'edit' => EditAnnualPlan::route('/{record}/edit'),
            'year' => AnnualPlanYear::route('/{record}/annee'),
        ];
    }
}

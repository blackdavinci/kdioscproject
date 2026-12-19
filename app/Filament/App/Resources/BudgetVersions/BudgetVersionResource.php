<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetVersions;

use App\Actions\Budget\BudgetVersionWorkflow;
use App\Filament\App\Resources\BudgetVersions\Pages\CreateBudgetVersion;
use App\Filament\App\Resources\BudgetVersions\Pages\EditBudgetVersion;
use App\Filament\App\Resources\BudgetVersions\Pages\ListBudgetVersions;
use App\Filament\App\Resources\BudgetVersions\Pages\ViewBudgetVersion;
use App\Filament\App\Resources\BudgetVersions\Schemas\BudgetVersionForm;
use App\Filament\App\Resources\BudgetVersions\Schemas\BudgetVersionInfolist;
use App\Models\BudgetVersion;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Versions du budget d'un projet (RM-12) : budget initial puis révisions.
 */
class BudgetVersionResource extends Resource
{
    protected static ?string $model = BudgetVersion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?string $modelLabel = 'version du budget';

    protected static ?string $pluralModelLabel = 'versions du budget';

    protected static ?string $navigationLabel = 'Versions du budget';

    protected static ?string $breadcrumb = 'Versions du budget';

    protected static string|UnitEnum|null $navigationGroup = 'Budget';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasAnyRole(['admin', 'responsable_financier', 'chef_projet']);
    }

    /** Seule une version en préparation se modifie ou s'abandonne (boutons et URL /edit). */
    public static function getEditAuthorizationResponse(Model $record): Response
    {
        $user = Filament::auth()->user();

        return $record instanceof BudgetVersion && $user instanceof User && BudgetVersionWorkflow::canEdit($user, $record)
            ? Response::allow()
            : Response::deny('Seule une version en préparation se modifie.');
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return self::getEditAuthorizationResponse($record);
    }

    public static function form(Schema $schema): Schema
    {
        return BudgetVersionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BudgetVersionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('project.title')->label('Projet')->searchable()->wrap(),
                TextColumn::make('name')->label('Version')->state(fn (BudgetVersion $record): string => $record->name()),
                TextColumn::make('status')->label('État')->badge(),
                TextColumn::make('total')->label('Montant total')
                    ->state(fn (BudgetVersion $record): string => $record->money($record->total()))
                    ->alignEnd(),
                TextColumn::make('approved_at')->label('Approuvée le')->date('d/m/Y')->placeholder('—'),
                TextColumn::make('approver_name')->label('Par')->state(fn (BudgetVersion $record): ?string => $record->approver?->getFilamentName())->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('project_id')->label('Projet')->relationship('project', 'title')->searchable()->preload(),
            ])
            ->recordUrl(fn (BudgetVersion $record): string => self::getUrl('view', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBudgetVersions::route('/'),
            'create' => CreateBudgetVersion::route('/create'),
            'view' => ViewBudgetVersion::route('/{record}'),
            'edit' => EditBudgetVersion::route('/{record}/edit'),
        ];
    }
}

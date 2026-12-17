<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Partners;

use App\Filament\App\Resources\Partners\Pages\CreatePartner;
use App\Filament\App\Resources\Partners\Pages\EditPartner;
use App\Filament\App\Resources\Partners\Pages\ListPartners;
use App\Filament\App\Resources\Partners\Pages\ViewPartner;
use App\Filament\App\Resources\Partners\RelationManagers\AgreementsRelationManager;
use App\Filament\App\Resources\Partners\Schemas\PartnerForm;
use App\Filament\App\Resources\Partners\Schemas\PartnerInfolist;
use App\Filament\App\Resources\Partners\Tables\PartnersTable;
use App\Filament\App\Support\OrganizationAccess;
use App\Models\Partner;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Partenaires de l'organisation (CDC v2.5 §6.1) : bailleurs, partenaires techniques, administrations, avec contacts et conventions.
 */
class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $modelLabel = 'partenaire';

    protected static ?string $pluralModelLabel = 'partenaires';

    protected static ?string $navigationLabel = 'Partenaires';

    protected static string|UnitEnum|null $navigationGroup = 'Mon organisation';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return OrganizationAccess::canView();
    }

    public static function canCreate(): bool
    {
        return OrganizationAccess::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return OrganizationAccess::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return OrganizationAccess::canManage();
    }

    public static function form(Schema $schema): Schema
    {
        return PartnerForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PartnerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            AgreementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartners::route('/'),
            'create' => CreatePartner::route('/create'),
            'view' => ViewPartner::route('/{record}'),
            'edit' => EditPartner::route('/{record}/edit'),
        ];
    }
}

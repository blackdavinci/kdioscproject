<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\InstitutionalDocuments;

use App\Filament\App\Resources\InstitutionalDocuments\Pages\CreateInstitutionalDocument;
use App\Filament\App\Resources\InstitutionalDocuments\Pages\EditInstitutionalDocument;
use App\Filament\App\Resources\InstitutionalDocuments\Pages\ListInstitutionalDocuments;
use App\Filament\App\Resources\InstitutionalDocuments\Pages\ViewInstitutionalDocument;
use App\Filament\App\Resources\InstitutionalDocuments\Schemas\InstitutionalDocumentForm;
use App\Filament\App\Resources\InstitutionalDocuments\Schemas\InstitutionalDocumentInfolist;
use App\Filament\App\Resources\InstitutionalDocuments\Tables\InstitutionalDocumentsTable;
use App\Filament\App\Support\OrganizationAccess;
use App\Models\InstitutionalDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Documents institutionnels (CDC v2.5 §6.1) : statuts, agrément, attestations, avec date d'expiration et rappel avant échéance.
 */
class InstitutionalDocumentResource extends Resource
{
    protected static ?string $model = InstitutionalDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?string $modelLabel = 'document';

    protected static ?string $pluralModelLabel = 'documents';

    protected static ?string $navigationLabel = 'Documents';

    protected static string|UnitEnum|null $navigationGroup = 'Mon organisation';

    protected static ?int $navigationSort = 4;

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
        return InstitutionalDocumentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InstitutionalDocumentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InstitutionalDocumentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstitutionalDocuments::route('/'),
            'create' => CreateInstitutionalDocument::route('/create'),
            'view' => ViewInstitutionalDocument::route('/{record}'),
            'edit' => EditInstitutionalDocument::route('/{record}/edit'),
        ];
    }
}

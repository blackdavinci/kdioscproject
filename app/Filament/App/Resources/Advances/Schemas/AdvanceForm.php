<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Schemas;

use App\Actions\Advances\AdvanceWorkflow;
use App\Models\Project;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AdvanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->description('Une avance est de l’argent remis à un agent avant une activité. Il la justifie ensuite par ses dépenses et rend ce qui n’a pas été dépensé.')
                ->schema([
                    Fieldset::make('Pour quoi ?')
                        ->columns(2)
                        ->schema([
                            Select::make('project_id')
                                ->label('Projet')
                                ->options(fn (): array => self::projectOptions())
                                ->searchable()
                                ->required()
                                ->live(),
                            Select::make('beneficiary_id')
                                ->label('Qui reçoit l’avance ?')
                                ->options(fn (Get $get): array => self::beneficiaryOptions($get('project_id')))
                                ->default(fn (): ?string => self::user()?->id)
                                ->searchable()
                                ->required(),
                            TextInput::make('purpose')
                                ->label('Objet')
                                ->placeholder('Ex. : Frais de mission pour la formation de Kankan')
                                ->required()
                                ->maxLength(255)
                                ->columnSpanFull(),
                            TextInput::make('amount_requested_gnf')
                                ->label('Montant demandé (GNF)')
                                ->numeric()
                                ->minValue(1)
                                ->required(),
                        ]),
                ]),
        ]);
    }

    private static function user(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    /** @return array<string, string> */
    private static function projectOptions(): array
    {
        $user = self::user();

        return Project::query()
            ->when(! ($user instanceof User && AdvanceWorkflow::isFinance($user)), fn ($q) => $q->whereHas('members', fn ($m) => $m->where('user_id', $user?->id)))
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }

    /**
     * Le service financier choisit parmi les membres du projet ; un agent ne
     * demande une avance que pour lui-même.
     *
     * @return array<string, string>
     */
    private static function beneficiaryOptions(?string $projectId): array
    {
        $user = self::user();

        if (! $user instanceof User) {
            return [];
        }

        if (! AdvanceWorkflow::isFinance($user)) {
            return [$user->id => $user->getFilamentName()];
        }

        return User::query()
            ->when(filled($projectId), fn ($q) => $q->whereIn('id', Project::query()->whereKey($projectId)->first()?->members()->whereNotNull('user_id')->pluck('user_id') ?? []))
            ->get()
            ->mapWithKeys(fn (User $u): array => [$u->id => $u->getFilamentName()])
            ->sort()
            ->all();
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Indicators\Schemas;

use App\Enums\IndicatorDirection;
use App\Enums\PeriodType;
use App\Models\LogframeNode;
use App\Models\Project;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class IndicatorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->schema([
                    Fieldset::make('À quel projet ?')
                        ->columns(2)
                        ->schema([
                            Select::make('project_id')
                                ->label('Projet')
                                ->options(fn (): array => Project::query()->orderBy('title')->pluck('title', 'id')->all())
                                ->searchable()
                                ->required()
                                ->live(),
                            Select::make('logframe_node_id')
                                ->label('Partie du projet mesurée')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'L’objectif, le résultat ou l’activité du cadre logique que cet indicateur mesure.')
                                ->options(fn (Get $get): array => self::nodeOptions($get('project_id')))
                                ->searchable()
                                ->required(),
                        ]),

                    Fieldset::make('Ce qu’on mesure')
                        ->columns(2)
                        ->schema([
                            TextInput::make('code')
                                ->label('Code')
                                ->maxLength(50),
                            TextInput::make('label')
                                ->label('Nom de l’indicateur')
                                ->placeholder('Ex. : Nombre de latrines construites')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('unit')
                                ->label('Unité')
                                ->placeholder('Ex. : latrines, personnes, %')
                                ->placeholder('personnes, %, ratio…')
                                ->maxLength(50),
                            Select::make('direction')
                                ->label('Le bon sens')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'En hausse : plus c’est haut, mieux c’est (ex. filles scolarisées). En baisse : plus c’est bas, mieux c’est (ex. cas de choléra).')
                                ->options(IndicatorDirection::class)
                                ->default(IndicatorDirection::Croissant)
                                ->required(),
                            TextInput::make('baseline_value')
                                ->label('Valeur de départ')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'Le chiffre mesuré avant le début du projet (on parle aussi de « baseline »).')
                                ->numeric(),
                            DatePicker::make('baseline_date')
                                ->label('Date de la valeur de départ')
                                ->native(false),
                        ]),

                    Fieldset::make('Tous les combien, et avec quel détail ?')
                        ->columns(2)
                        ->schema([
                            Select::make('period_type')
                                ->label('Fréquence de mesure')
                                ->options(PeriodType::class)
                                ->default(PeriodType::Trimestriel)
                                ->required(),
                            Toggle::make('disaggregations.sex')
                                ->label('Séparer femmes et hommes'),
                            Toggle::make('disaggregations.age')
                                ->label('Séparer par tranche d’âge'),
                            Toggle::make('disaggregations.locality')
                                ->label('Séparer par localité'),
                        ]),
                ]),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected static function nodeOptions(mixed $projectId): array
    {
        if (blank($projectId)) {
            return [];
        }

        return LogframeNode::query()
            ->where('project_id', $projectId)
            ->orderBy('position')
            ->get()
            ->mapWithKeys(fn (LogframeNode $n): array => [$n->id => trim(($n->code ? $n->code.' — ' : '').$n->title)])
            ->all();
    }
}

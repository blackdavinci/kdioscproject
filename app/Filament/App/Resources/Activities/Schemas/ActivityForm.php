<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Activities\Schemas;

use App\Enums\DisaggregationPhase;
use App\Enums\LogframeNodeType;
use App\Filament\App\Resources\Activities\Support\ActivityDisaggregation;
use App\Models\GeoUnit;
use App\Models\Locality;
use App\Models\LogframeNode;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Planification')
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
                                ->label('Étape prévue dans le projet')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'C’est l’activité telle qu’elle est écrite dans le cadre logique, le plan du projet validé avec le bailleur.')
                                ->options(fn (Get $get): array => self::activityNodes($get('project_id')))
                                ->searchable()
                                ->required(),
                            TextInput::make('title')
                                ->label('Nom de l’activité')
                                ->placeholder('Ex. : Causerie sur l’hygiène à Kankan')
                                ->required()
                                ->maxLength(255)
                                ->columnSpanFull(),
                        ]),

                    Fieldset::make('Quand ?')
                        ->columns(2)
                        ->schema([
                            DatePicker::make('planned_start')
                                ->label('Date prévue (début)')
                                ->native(false)
                                ->required(),
                            DatePicker::make('planned_end')
                                ->label('Date prévue (fin)')
                                ->native(false)
                                ->afterOrEqual('planned_start'),
                        ]),

                    Fieldset::make('Où ?')
                        ->columns(2)
                        ->schema([
                            Select::make('geo_unit_id')
                                ->label('Zone administrative')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'Région, préfecture, sous-préfecture ou commune.')
                                ->getSearchResultsUsing(fn (string $search): array => GeoUnit::query()->where('active', true)->where('name', 'ilike', "%{$search}%")->orderBy('name')->limit(50)->pluck('name', 'id')->all())
                                ->getOptionLabelUsing(fn ($value): ?string => GeoUnit::whereKey($value)->value('name'))
                                ->searchable(),
                            Select::make('locality_id')
                                ->label('Localité')
                                ->options(fn (): array => Locality::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable(),
                            TextInput::make('latitude')
                                ->label('Latitude')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'Facultatif : position GPS relevée sur place avec un téléphone.')
                                ->numeric()
                                ->minValue(-90)
                                ->maxValue(90),
                            TextInput::make('longitude')
                                ->label('Longitude')
                                ->numeric()
                                ->minValue(-180)
                                ->maxValue(180),
                        ]),

                    Fieldset::make('Qui s’en occupe ?')
                        ->columns(2)
                        ->schema([
                            Select::make('responsible_user_id')
                                ->label('Responsable (a un compte)')
                                ->options(fn (Get $get): array => self::teamUsers($get('project_id')))
                                ->searchable(),
                            Select::make('responsible_team_member_id')
                                ->label('Responsable (sans compte)')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'Pour un animateur ou un relais communautaire qui ne se connecte pas à KDI OSC.')
                                ->options(fn (Get $get): array => self::teamMembers($get('project_id')))
                                ->searchable(),
                            Textarea::make('planned_resources')
                                ->label('Matériel et moyens prévus')
                                ->rows(2)
                                ->columnSpanFull(),
                        ]),

                    ActivityDisaggregation::fieldset(DisaggregationPhase::Planned, 'Participants prévus'),
                ]),

            Section::make('Compte rendu, une fois l’activité faite')
                ->columnSpanFull()
                ->description('À renseigner après l’activité (saisie différée possible).')
                ->schema([
                    DatePicker::make('realized_at')
                        ->label('Date où l’activité a eu lieu')
                        ->native(false)
                        ->maxDate(now())
                        ->helperText('Le jour sur le terrain, même si vous saisissez plus tard.'),
                    Textarea::make('description')
                        ->label('Comment ça s’est passé ?')
                        ->rows(3)
                        ->columnSpanFull(),
                    Textarea::make('difficulties')
                        ->label('Difficultés rencontrées')
                        ->rows(2),
                    Textarea::make('corrective_measures')
                        ->label('Ce qui sera fait pour corriger')
                        ->rows(2),

                    ActivityDisaggregation::fieldset(DisaggregationPhase::Real, 'Participants réels'),

                    SpatieMediaLibraryFileUpload::make('justificatifs')
                        ->label('Photos et preuves')
                        ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'Photos de l’activité, liste de présence photographiée, PDF. 10 Mo maximum par fichier.')
                        ->collection('justificatifs')
                        ->multiple()
                        ->reorderable()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                        ->maxSize(10240)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected static function activityNodes(mixed $projectId): array
    {
        if (blank($projectId)) {
            return [];
        }

        return LogframeNode::query()
            ->where('project_id', $projectId)
            ->where('type', LogframeNodeType::Activite->value)
            ->orderBy('position')
            ->get()
            ->mapWithKeys(fn (LogframeNode $n): array => [$n->id => trim(($n->code ? $n->code.' — ' : '').$n->title)])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected static function teamUsers(mixed $projectId): array
    {
        $project = blank($projectId) ? null : Project::find($projectId);

        if (! $project instanceof Project) {
            return [];
        }

        return $project->members()
            ->whereNotNull('user_id')
            ->with('user')
            ->get()
            ->mapWithKeys(fn ($m): array => $m->user instanceof User ? [$m->user->id => $m->user->getFilamentName()] : [])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected static function teamMembers(mixed $projectId): array
    {
        $project = blank($projectId) ? null : Project::find($projectId);

        if (! $project instanceof Project) {
            return [];
        }

        return $project->members()
            ->whereNotNull('team_member_id')
            ->with('teamMember')
            ->get()
            ->mapWithKeys(fn ($m): array => $m->teamMember instanceof TeamMember ? [$m->teamMember->id => $m->teamMember->full_name] : [])
            ->all();
    }
}

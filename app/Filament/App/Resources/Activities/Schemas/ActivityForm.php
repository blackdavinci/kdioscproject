<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Activities\Schemas;

use App\Enums\DisaggregationPhase;
use App\Enums\LogframeNodeType;
use App\Filament\App\Resources\Activities\Support\ActivityDisaggregation;
use App\Models\AnnualObjective;
use App\Models\GeoUnit;
use App\Models\Locality;
use App\Models\LogframeNode;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                    Fieldset::make('À quoi sert cette activité ?')
                        ->columns(2)
                        ->schema([
                            Select::make('project_id')
                                ->label('Projet')
                                ->placeholder('Aucun : activité de l’organisation')
                                ->helperText('Laissez vide pour une activité propre à l’organisation (assemblée générale, campagne interne…).')
                                ->options(fn (): array => Project::query()->orderBy('title')->pluck('title', 'id')->all())
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('logframe_node_id', null)),
                            Select::make('logframe_node_id')
                                ->label('Étape prévue dans le projet')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'C’est l’activité telle qu’elle est écrite dans le cadre logique, le plan du projet validé avec le bailleur.')
                                ->options(fn (Get $get): array => self::activityNodes($get('project_id')))
                                ->searchable()
                                ->visible(fn (Get $get): bool => filled($get('project_id')))
                                ->required(fn (Get $get): bool => filled($get('project_id'))),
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
                                ->live()
                                ->required(),
                            DatePicker::make('planned_end')
                                ->label('Date prévue (fin)')
                                ->native(false)
                                ->live()
                                ->afterOrEqual('planned_start'),
                        ]),

                    Fieldset::make('Pour quel objectif de l’année ?')
                        ->schema([
                            Select::make('annualObjectives')
                                ->label('Objectifs de l’année auxquels elle contribue')
                                ->placeholder(fn (Get $get): string => blank($get('planned_start')) ? 'Choisissez d’abord la date prévue' : 'Choisissez un ou plusieurs objectifs')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'Les objectifs du plan annuel de l’organisation. Seuls ceux de l’exercice qui couvre les dates de l’activité sont proposés.')
                                ->relationship('annualObjectives', 'title')
                                ->multiple()
                                ->preload()
                                ->options(fn (Get $get): array => self::objectiveOptions($get('planned_start'), $get('planned_end')))
                                ->getOptionLabelFromRecordUsing(fn (AnnualObjective $record): string => $record->fullTitle())
                                ->pivotData(fn (): array => ['organization_id' => Filament::getTenant()?->getKey()])
                                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    $allowed = array_keys(self::objectiveOptions($get('planned_start'), $get('planned_end')));
                                    if (array_diff((array) $value, $allowed) !== []) {
                                        $fail('Un objectif choisi n’appartient pas au plan de l’exercice qui couvre les dates de l’activité.');
                                    }
                                })
                                ->noOptionsMessage('Aucun plan annuel ne couvre ces dates.')
                                ->columnSpanFull(),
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
     * Objectifs annuels proposés : ceux des plans dont l'exercice couvre les dates (RM-03).
     *
     * @return array<string, string>
     */
    public static function objectiveOptions(mixed $start, mixed $end = null): array
    {
        if (blank($start)) {
            return [];
        }

        return AnnualObjective::query()
            ->forPeriod((string) $start, blank($end) ? null : (string) $end)
            ->with('plan')
            ->orderBy('annual_plan_id')
            ->orderBy('position')
            ->get()
            ->mapWithKeys(fn (AnnualObjective $o): array => [$o->id => $o->fullTitle().' ('.$o->plan->title.')'])
            ->all();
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
            // Activité de l'organisation : toute l'équipe peut en être responsable.
            return User::query()
                ->get()
                ->mapWithKeys(fn (User $u): array => [$u->id => $u->getFilamentName()])
                ->sort()
                ->all();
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
            return TeamMember::query()->orderBy('full_name')->pluck('full_name', 'id')->all();
        }

        return $project->members()
            ->whereNotNull('team_member_id')
            ->with('teamMember')
            ->get()
            ->mapWithKeys(fn ($m): array => $m->teamMember instanceof TeamMember ? [$m->teamMember->id => $m->teamMember->full_name] : [])
            ->all();
    }
}

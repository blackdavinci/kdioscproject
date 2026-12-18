@php
    $months = $this->months();
    $groups = $this->groups();
    $tones = [
        'done' => 'bg-success-500',
        'planned' => 'bg-primary-500',
        'late' => 'bg-danger-500',
        'cancelled' => 'bg-gray-300 dark:bg-gray-600',
    ];
    $badges = [
        'done' => 'success',
        'planned' => 'info',
        'late' => 'danger',
        'cancelled' => 'gray',
    ];
@endphp

<x-filament-panels::page>
    <div class="flex flex-wrap items-end gap-3">
        <label class="min-w-56 flex-1 sm:flex-none">
            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Période</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="quarter">
                    <option value="">Toute l’année</option>
                    @foreach ($this->quarterOptions() as $q => $label)
                        <option value="{{ $q }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        <label class="min-w-56 flex-1 sm:flex-none">
            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Projet</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="project">
                    <option value="">Toutes les activités</option>
                    @foreach ($this->projectOptions() as $id => $title)
                        <option value="{{ $id }}">{{ $title }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        <label class="min-w-56 flex-1 sm:flex-none">
            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Responsable</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="responsible">
                    <option value="">Tout le monde</option>
                    @foreach ($this->responsibleOptions() as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>

        <div class="ml-auto flex flex-wrap items-center gap-3 text-sm text-gray-600 dark:text-gray-300">
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-4 rounded-sm bg-primary-500"></span>Prévue</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-4 rounded-sm bg-success-500"></span>Faite</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-4 rounded-sm bg-danger-500"></span>En retard</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-4 rounded-sm bg-gray-300 dark:bg-gray-600"></span>Annulée</span>
        </div>
    </div>

    @foreach ($groups as $group)
        @continue($group['objective'] === null && $group['rows'] === [])

        <x-filament::section :compact="true">
            <x-slot name="heading">
                @if ($group['objective'])
                    <span class="mr-2 inline-flex rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-white/10 dark:text-gray-200">{{ $group['objective']->code }}</span>{{ $group['objective']->title }}
                @else
                    Activités rattachées à aucun objectif
                @endif
            </x-slot>
            @if ($group['objective']?->responsible)
                <x-slot name="description">Responsable : {{ $group['objective']->responsible->getFilamentName() }}</x-slot>
            @endif

            @if ($group['rows'] === [])
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucune activité sur cette période pour cet objectif.</p>
            @else
                <div class="-mx-2 overflow-x-auto">
                    <table class="w-full min-w-[48rem] border-separate border-spacing-x-0 border-spacing-y-1 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                <th class="w-80 px-2 py-1 font-medium">Activité</th>
                                @foreach ($months as $m)
                                    <th class="px-0.5 py-1 text-center font-medium">{{ $m->translatedFormat('M') }}</th>
                                @endforeach
                                <th class="w-28 px-2 py-1 text-right font-medium">État</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group['rows'] as $row)
                                <tr class="align-middle">
                                    <td class="px-2 py-1.5">
                                        @if ($row['url'])
                                            <a href="{{ $row['url'] }}" class="font-medium text-gray-950 hover:text-primary-600 hover:underline dark:text-white @if ($row['tone'] === 'cancelled') line-through @endif">{{ $row['title'] }}</a>
                                        @else
                                            <span class="font-medium text-gray-950 dark:text-white">{{ $row['title'] }}</span>
                                        @endif
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $row['context'] }} · {{ $row['dates'] }} · {{ $row['responsible'] }}</div>
                                    </td>
                                    @foreach ($row['cells'] as $covered)
                                        <td class="px-0.5">
                                            <div class="h-3 rounded-sm {{ $covered ? $tones[$row['tone']] : 'bg-gray-100 dark:bg-white/5' }}"></div>
                                        </td>
                                    @endforeach
                                    <td class="px-2 text-right">
                                        <x-filament::badge :color="$badges[$row['tone']]" class="inline-flex">{{ $row['label'] }}</x-filament::badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endforeach
</x-filament-panels::page>

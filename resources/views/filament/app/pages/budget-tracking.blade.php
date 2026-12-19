<x-filament-panels::page>
    <div class="mb-4 max-w-xl">
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="projectId">
                @foreach ($this->projectOptions() as $id => $title)
                    <option value="{{ $id }}">{{ $title }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    @php($lines = $this->lines())
    @php($totals = $this->totals())
    @php($treasury = $this->treasury())
    @php($currency = $this->currency())

    @if ($treasury !== [])
        <div class="mb-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ([
                'realise' => ['Réalisé', 'Dépenses validées'],
                'paye' => ['Payé', 'Paiements + imputations sur avances'],
                'reste_a_payer' => ['Reste à payer', 'Réalisé − payé'],
                'avances_a_justifier' => ['Avances à justifier', 'Versé − justifié − remboursé'],
                'tresorerie_decaissee' => ['Trésorerie décaissée', 'Paiements + avances versées − reliquats remboursés'],
            ] as $key => [$label, $hint])
                <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</p>
                    <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $this->money($treasury[$key]) }}</p>
                    <p class="mt-1 text-xs text-gray-400">{{ $hint }}</p>
                </div>
            @endforeach
        </div>
    @endif

    @php($version = $this->versionNote())
    @if ($version !== null)
        <div @class([
            'mb-4 rounded-xl px-4 py-3 text-sm ring-1',
            'bg-success-50 text-success-800 ring-success-600/20 dark:bg-success-500/10 dark:text-success-300' => $version['approved'],
            'bg-warning-50 text-warning-800 ring-warning-600/20 dark:bg-warning-500/10 dark:text-warning-300' => ! $version['approved'],
        ])>
            {{ $version['text'] }}
            @if ($version['url'])
                · <a href="{{ $version['url'] }}" class="font-medium underline">Voir les versions</a>
            @endif
        </div>
    @endif

    <x-filament::section>
        @if ($lines->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">Aucune ligne budgétaire pour ce projet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm [&_td]:px-2 [&_th]:px-2 [&_.text-right]:whitespace-nowrap">
                    <thead>
                        <tr class="text-left text-gray-500 dark:text-gray-400">
                            <th class="py-2">Rubrique</th>
                            <th>Ligne</th>
                            <th class="text-right">Approuvé</th>
                            <th class="text-right">Engagé</th>
                            <th class="text-right">Réalisé</th>
                            <th class="text-right">Payé</th>
                            <th class="text-right">Disponible</th>
                            <th>Consommation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lines as $line)
                            @php($rate = $line->consumptionRate())
                            @php($pct = $rate !== null ? round($rate * 100) : null)
                            @php($color = $line->isOverspent() ? 'bg-danger-500' : ($line->isOverThreshold() ? 'bg-warning-500' : 'bg-success-500'))
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="py-2">{{ $line->category?->name ?? '—' }}</td>
                                <td class="font-medium">{{ $line->label }}</td>
                                <td class="text-right">{{ $this->money($line->amount) }}</td>
                                <td class="text-right">{{ $this->money($line->committed()) }}</td>
                                <td class="text-right">{{ $this->money($line->spent()) }}</td>
                                <td class="text-right">{{ $this->money($line->paid()) }}</td>
                                <td class="text-right {{ $line->isOverspent() ? 'text-danger-600 font-semibold' : '' }}">{{ $this->money($line->available()) }}</td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <div class="relative h-2.5 w-24 rounded bg-gray-100 dark:bg-white/10">
                                            @if ($pct !== null)
                                                <div class="absolute inset-y-0 left-0 rounded {{ $color }}" style="width: {{ min(100, $pct) }}%"></div>
                                            @endif
                                        </div>
                                        <span class="text-xs">{{ $pct !== null ? $pct.' %' : '—' }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-gray-200 dark:border-white/20 font-semibold">
                            <td class="py-2" colspan="2">TOTAL</td>
                            <td class="text-right">{{ $this->money($totals['budget']) }}</td>
                            <td class="text-right">{{ $this->money($totals['committed']) }}</td>
                            <td class="text-right">{{ $this->money($totals['spent']) }}</td>
                            <td class="text-right">{{ $this->money($totals['paid']) }}</td>
                            <td class="text-right">{{ $this->money($totals['available']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Montants en {{ $currency }}, devise du budget du projet. Vert : sous le seuil · Orange : seuil atteint · Rouge : dépassement. Aucun de ces montants n’est le solde bancaire.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>

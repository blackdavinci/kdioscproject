@php($s = $this->suggestion())
<x-filament-widgets::widget>
    <div @class([
        'flex flex-wrap items-center gap-4 rounded-2xl border bg-white p-5 dark:bg-gray-900',
        'border-orange-200 dark:border-orange-500/30' => $s['tone'] === 'warning',
        'border-emerald-200 dark:border-emerald-500/30' => $s['tone'] === 'success',
    ])>
        <div @class([
            'flex size-11 shrink-0 items-center justify-center rounded-full',
            'bg-orange-50 text-orange-700 dark:bg-orange-500/10 dark:text-orange-300' => $s['tone'] === 'warning',
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $s['tone'] === 'success',
        ])>
            @if ($s['tone'] === 'warning')
                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="size-6" />
            @else
                <x-filament::icon icon="heroicon-o-check-circle" class="size-6" />
            @endif
        </div>

        <div class="flex min-w-64 flex-1 flex-col">
            <span class="font-semibold text-gray-950 dark:text-white">{{ $s['title'] }}</span>
            <span class="text-gray-600 dark:text-gray-300">{{ $s['message'] }}</span>
        </div>

        @if ($s['actionUrl'])
            <x-filament::button tag="a" :href="$s['actionUrl']" outlined>
                {{ $s['actionLabel'] }}
            </x-filament::button>
        @endif
    </div>
</x-filament-widgets::widget>

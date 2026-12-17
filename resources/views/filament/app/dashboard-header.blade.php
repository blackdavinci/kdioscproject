{{-- Bannière d'accueil : salutation, organisation, date, action principale. --}}
@php
    // Maillage décoratif : deux nappes de lignes courbes qui se croisent (calculées une fois, pas d'image externe).
    $wave = function (int $count, callable $shape): array {
        $paths = [];
        for ($i = 0; $i < $count; $i++) {
            $paths[] = $shape($i / max(1, $count - 1));
        }

        return $paths;
    };
    $layerA = $wave(34, fn (float $t): string => sprintf(
        'M 150 %.1f C 380 %.1f, 560 %.1f, 820 %.1f',
        150 + 40 * $t, 230 - 220 * $t, -20 + 200 * $t, 0 + 190 * $t,
    ));
    $layerB = $wave(26, fn (float $t): string => sprintf(
        'M 240 %.1f C 430 %.1f, 620 %.1f, 820 %.1f',
        190 - 30 * $t, 160 - 180 * $t, 220 - 120 * $t, 20 + 160 * $t,
    ));
@endphp
<header class="relative overflow-hidden rounded-2xl border border-gray-200 bg-linear-to-r from-primary-50/80 via-white to-white px-6 py-8 sm:px-8 sm:py-10 dark:border-white/10 dark:from-primary-500/10 dark:via-gray-900 dark:to-gray-900">
    <svg aria-hidden="true" class="kdi-waves pointer-events-none absolute inset-y-0 right-0 h-full w-full max-w-3xl" viewBox="0 0 800 200" preserveAspectRatio="none" fill="none">
        <defs>
            <linearGradient id="kdi-wave-stroke" x1="0" y1="0" x2="1" y2="0">
                <stop offset="0" stop-color="#22d3ee" />
                <stop offset="0.55" stop-color="#2563eb" />
                <stop offset="1" stop-color="#6d28d9" />
            </linearGradient>
            <linearGradient id="kdi-wave-fade" x1="0" y1="0" x2="1" y2="0">
                <stop offset="0.15" stop-color="#fff" stop-opacity="0" />
                <stop offset="0.5" stop-color="#fff" stop-opacity="1" />
            </linearGradient>
            <mask id="kdi-wave-mask">
                <rect width="800" height="200" fill="url(#kdi-wave-fade)" />
            </mask>
        </defs>
        <g mask="url(#kdi-wave-mask)" stroke="url(#kdi-wave-stroke)" stroke-width="1" class="opacity-90 dark:opacity-60">
            <g class="kdi-waves-a">
                @foreach ($layerA as $d)
                    <path d="{{ $d }}" />
                @endforeach
            </g>
            <g class="kdi-waves-b" stroke-opacity="0.6">
                @foreach ($layerB as $d)
                    <path d="{{ $d }}" />
                @endforeach
            </g>
        </g>
    </svg>

    <div class="relative flex flex-wrap items-end justify-between gap-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold tracking-tight text-gray-950 sm:text-3xl dark:text-white">
                Bonjour <span class="bg-linear-to-r from-teal-600 to-primary-600 bg-clip-text text-transparent dark:from-teal-300 dark:to-primary-300">{{ $firstName }}</span>
            </h1>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                {{ $organization }} · {{ $today }} · Vue d’ensemble de votre activité
            </p>
        </div>

        @if ($createUrl)
            <x-filament::button tag="a" :href="$createUrl" icon="heroicon-o-plus">
                Noter une activité faite
            </x-filament::button>
        @endif
    </div>
</header>

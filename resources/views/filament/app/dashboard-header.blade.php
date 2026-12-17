{{-- Bannière d'accueil : salutation, organisation, date, action principale. --}}
<header class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white px-6 py-6 sm:px-8 dark:border-white/10 dark:bg-gray-900">
    {{-- Décor discret : arcs concentriques dans le bleu du thème, purement décoratifs. --}}
    <svg aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 h-80 w-80 text-primary-100 dark:text-primary-500/10" viewBox="0 0 320 320" fill="none" stroke="currentColor" stroke-width="2">
        @foreach ([40, 70, 100, 130, 160] as $r)
            <circle cx="220" cy="100" r="{{ $r }}" />
        @endforeach
    </svg>

    <div class="relative flex flex-wrap items-end justify-between gap-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold tracking-tight text-gray-950 sm:text-3xl dark:text-white">
                Bonjour <span class="text-primary-600 dark:text-primary-400">{{ $firstName }}</span>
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

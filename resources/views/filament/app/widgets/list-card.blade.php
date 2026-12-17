{{--
    Carte « liste » de l'accueil : titre + compteur, lien « Voir tout → », puis des
    lignes { icon, title, subtitle, url, badge, badgeColor, meta }.
--}}
<x-filament-widgets::widget>
    <section class="flex h-full flex-col rounded-2xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900">
        <div class="flex flex-wrap items-center gap-3 px-6 pt-5 pb-3">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $heading }}</h2>
            <span class="inline-flex min-w-7 items-center justify-center rounded-full border border-gray-300 px-2 text-sm font-semibold text-gray-700 dark:border-white/20 dark:text-gray-200">{{ $count }}</span>
            @if ($moreUrl)
                <a href="{{ $moreUrl }}" class="ms-auto inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primary-600 hover:text-primary-700 hover:underline dark:text-primary-400">
                    {{ $moreLabel }}
                    <x-filament::icon icon="heroicon-m-arrow-right" class="size-5" />
                </a>
            @endif
        </div>

        @forelse ($rows as $row)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-gray-100 px-6 py-4 dark:border-white/5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400">
                    <x-filament::icon :icon="$row['icon']" class="size-5" />
                </div>
                <div class="flex min-w-48 flex-1 flex-col">
                    @if ($row['url'])
                        <a href="{{ $row['url'] }}" class="text-sm font-semibold text-gray-950 hover:text-primary-600 hover:underline dark:text-white">{{ $row['title'] }}</a>
                    @else
                        <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $row['title'] }}</span>
                    @endif
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $row['subtitle'] }}</span>
                </div>
                <div class="ms-auto flex flex-col items-end gap-1">
                    <x-filament::badge :color="$row['badgeColor']">{{ $row['badge'] }}</x-filament::badge>
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $row['meta'] }}</span>
                </div>
            </div>
        @empty
            <p class="border-t border-gray-100 px-6 py-8 text-center text-gray-500 dark:border-white/5 dark:text-gray-400">{{ $empty }}</p>
        @endforelse
    </section>
</x-filament-widgets::widget>

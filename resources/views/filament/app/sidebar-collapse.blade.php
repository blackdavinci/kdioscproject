{{-- Bouton « Réduire » en bas du menu (bureau) : replie le menu en icônes, ou le rouvre. --}}
<div class="hidden border-t border-gray-200 px-3 py-2 lg:block dark:border-white/10">
    <button
        type="button"
        x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
        x-bind:aria-label="$store.sidebar.isOpen ? 'Réduire le menu' : 'Ouvrir le menu'"
        class="flex min-h-9 w-full items-center justify-center gap-2 rounded-lg border border-primary-600 px-3 text-sm font-semibold text-primary-700 hover:bg-primary-50 dark:border-primary-400 dark:text-primary-300 dark:hover:bg-primary-500/10"
    >
        <span x-show="$store.sidebar.isOpen" class="flex items-center gap-2">
            <x-filament::icon icon="heroicon-o-chevron-double-left" class="size-4" />
            Réduire
        </span>
        <span x-show="! $store.sidebar.isOpen" x-cloak>
            <x-filament::icon icon="heroicon-o-chevron-double-right" class="size-4" />
        </span>
    </button>
</div>

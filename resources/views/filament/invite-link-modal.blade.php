@props([
    'url' => '',
    'message' => null,
])

<div class="space-y-6">
    @if ($message)
        <div class="flex items-start gap-3 rounded-lg border border-warning-300 bg-warning-50 p-4 dark:border-warning-700/40 dark:bg-warning-500/10">
            <x-filament::icon
                icon="heroicon-o-exclamation-triangle"
                class="mt-0.5 h-5 w-5 flex-none text-warning-600 dark:text-warning-400"
            />
            <p class="text-sm text-warning-800 dark:text-warning-200">
                {{ $message }}
            </p>
        </div>
    @endif

    <div>
        <label class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">
            {{ __('Invitation link') }}
        </label>
        <div
            x-data="{ copied: false, copy() { navigator.clipboard.writeText(@js($url)); this.copied = true; setTimeout(() => this.copied = false, 1500); } }"
            class="flex items-stretch gap-2"
        >
            <code class="min-w-0 flex-1 overflow-x-auto rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-mono text-sm text-gray-950 dark:border-white/10 dark:bg-white/5 dark:text-white">{{ $url }}</code>
            <x-filament::button
                type="button"
                size="md"
                color="gray"
                x-on:click="copy()"
                class="flex-none"
            >
                <span x-show="!copied" class="inline-flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-m-clipboard" class="h-4 w-4" />
                    {{ __('Copy') }}
                </span>
                <span x-show="copied" x-cloak class="inline-flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-m-check" class="h-4 w-4" />
                    {{ __('Copied') }}
                </span>
            </x-filament::button>
        </div>
    </div>
</div>

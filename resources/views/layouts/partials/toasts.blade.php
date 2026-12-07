@if (session('success') || session('error'))
    <div class="fixed inset-x-4 bottom-4 z-[80] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-6 sm:bottom-6" aria-live="polite">
        @if (session('success'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-2 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100"
                x-init="setTimeout(() => show = false, 6000)"
                class="flex w-[min(26rem,calc(100vw-2rem))] items-start gap-3 rounded-xl border border-line bg-surface p-3.5 shadow-lg"
                role="status"
            >
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-success-soft text-success">
                    <x-icon name="check" class="h-3.5 w-3.5" />
                </span>
                <p class="flex-1 text-xs leading-5 text-ink">{{ session('success') }}</p>
                <button type="button" class="text-faint transition-colors hover:text-ink" @click="show = false" aria-label="Dismiss">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
            </div>
        @endif

        @if (session('error'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-2 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100"
                x-init="setTimeout(() => show = false, 8000)"
                class="flex w-[min(26rem,calc(100vw-2rem))] items-start gap-3 rounded-xl border border-line bg-surface p-3.5 shadow-lg"
                role="alert"
            >
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger">
                    <x-icon name="alert-triangle" class="h-3.5 w-3.5" />
                </span>
                <p class="flex-1 text-xs leading-5 text-ink">{{ session('error') }}</p>
                <button type="button" class="text-faint transition-colors hover:text-ink" @click="show = false" aria-label="Dismiss">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
            </div>
        @endif
    </div>
@endif

@if (session('success') || session('error'))
    <div class="fixed inset-x-4 bottom-4 z-[80] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-6 sm:bottom-6" aria-live="polite">
        @if (session('success'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                x-transition:leave-end="translate-y-1 scale-95 opacity-0"
                x-init="setTimeout(() => show = false, 6000)"
                class="toast relative flex w-[min(26rem,calc(100vw-2rem))] items-start gap-3 overflow-hidden rounded-xl border border-line bg-surface p-3.5 shadow-lg"
                role="status"
            >
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-success-soft text-success">
                    <x-icon name="check" class="h-3.5 w-3.5" />
                </span>
                <p class="flex-1 text-xs leading-5 text-ink">{{ session('success') }}</p>
                <button type="button" class="text-faint transition-colors hover:text-ink" @click="show = false" aria-label="Dismiss">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
                <span class="toast-progress absolute inset-x-0 bottom-0 h-0.5 bg-success/50" style="animation-duration: 6000ms"></span>
            </div>
        @endif

        @if (session('error'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                x-transition:leave-end="translate-y-1 scale-95 opacity-0"
                x-init="setTimeout(() => show = false, 8000)"
                class="toast relative flex w-[min(26rem,calc(100vw-2rem))] items-start gap-3 overflow-hidden rounded-xl border border-line bg-surface p-3.5 shadow-lg"
                role="alert"
            >
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger">
                    <x-icon name="alert-triangle" class="h-3.5 w-3.5" />
                </span>
                <p class="flex-1 text-xs leading-5 text-ink">{{ session('error') }}</p>
                <button type="button" class="text-faint transition-colors hover:text-ink" @click="show = false" aria-label="Dismiss">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
                <span class="toast-progress absolute inset-x-0 bottom-0 h-0.5 bg-danger/50" style="animation-duration: 8000ms"></span>
            </div>
        @endif
    </div>
@endif

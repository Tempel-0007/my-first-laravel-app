<div
    x-data
    x-show="$store.confirmDialog.open"
    x-cloak
    x-transition.opacity.duration.150ms
    class="fixed inset-0 z-[90] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-dialog-title"
>
    <div class="absolute inset-0 bg-black/45 backdrop-blur-[2px]" @click="$store.confirmDialog.close()"></div>

    <div class="dialog-panel relative w-full max-w-sm rounded-xl border border-line bg-surface p-5 shadow-xl" @keydown.escape.window="$store.confirmDialog.close()">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-danger-soft text-danger">
                <x-icon name="alert-triangle" class="h-[18px] w-[18px]" />
            </span>
            <div class="min-w-0">
                <h2 id="confirm-dialog-title" class="text-sm font-semibold text-ink" x-text="$store.confirmDialog.title"></h2>
                <p class="mt-1 text-xs leading-5 text-muted" x-text="$store.confirmDialog.message"></p>
            </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="btn btn-secondary btn-sm" @click="$store.confirmDialog.close()">Cancel</button>
            <button type="button" class="btn btn-danger btn-sm" x-text="$store.confirmDialog.confirmLabel" @click="$store.confirmDialog.confirm()"></button>
        </div>
    </div>
</div>

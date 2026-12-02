<div x-data x-cloak x-show="$store.confirm.open"
     @keydown.escape.window="$store.confirm.cancel()"
     class="fixed inset-0 z-[60] flex items-center justify-center p-4">
    <div x-show="$store.confirm.open" x-transition.opacity class="absolute inset-0 bg-slate-900/50" @click="$store.confirm.cancel()"></div>

    <div x-show="$store.confirm.open" x-transition
         x-trap.noscroll="$store.confirm.open"
         class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
        <div class="flex items-start gap-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                 :class="$store.confirm.danger ? 'bg-red-100 text-red-600' : 'bg-primary-100 text-primary-600'">
                <x-heroicon-o-exclamation-triangle class="h-6 w-6" />
            </div>
            <div class="flex-1">
                <h3 class="text-base font-semibold text-slate-800" x-text="$store.confirm.title"></h3>
                <p class="mt-1 text-sm text-slate-500" x-text="$store.confirm.message"></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" class="btn-secondary" @click="$store.confirm.cancel()">Batal</button>
            <button type="button" :class="$store.confirm.danger ? 'btn-danger' : 'btn-primary'"
                    @click="$store.confirm.accept()" x-text="$store.confirm.confirmText"></button>
        </div>
    </div>
</div>

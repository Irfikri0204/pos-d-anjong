@php
    $flash = collect(['success', 'error', 'warning', 'info'])
        ->filter(fn ($type) => session()->has($type))
        ->map(fn ($type) => ['message' => session($type), 'type' => $type])
        ->values();
@endphp

<div x-data
     x-init="@js($flash).forEach(t => $store.toasts.push(t.message, t.type))"
     class="pointer-events-none fixed right-4 top-4 z-[70] flex w-full max-w-sm flex-col gap-2">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div x-transition.opacity.duration.200ms
             class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-white p-4 shadow-lg"
             :class="{
                'border-green-200': toast.type === 'success',
                'border-red-200': toast.type === 'error',
                'border-amber-200': toast.type === 'warning',
                'border-primary-200': toast.type === 'info',
             }">
            <span class="mt-0.5 h-2.5 w-2.5 shrink-0 rounded-full"
                  :class="{
                    'bg-green-600': toast.type === 'success',
                    'bg-red-600': toast.type === 'error',
                    'bg-amber-500': toast.type === 'warning',
                    'bg-primary-600': toast.type === 'info',
                  }"></span>
            <p class="flex-1 text-sm text-slate-700" x-text="toast.message"></p>
            <button type="button" @click="$store.toasts.remove(toast.id)" class="text-slate-400 hover:text-slate-600" title="Tutup">
                <x-heroicon-m-x-mark class="h-4 w-4" />
            </button>
        </div>
    </template>
</div>

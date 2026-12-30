@props(['label', 'half', 'model', 'disabled' => false])

{{-- 数の増減はブラウザの中（Alpine.js）だけで行い、「ゲームを保存」を押したときにまとめてサーバーへ送る --}}
<div x-data="{ value: $wire.entangle('{{ $model }}') }" role="group" aria-label="{{ $half }}の{{ $label }}" class="flex items-center justify-between">
    <span class="font-bold">{{ $label }}</span>

    <div class="flex items-center gap-2">
        <button
            type="button"
            x-on:click="value = Math.max(0, value - 1)"
            x-bind:disabled="value <= 0"
            @disabled($disabled)
            aria-label="{{ $label }}を1減らす"
            class="size-12 touch-manipulation rounded-md border border-zinc-400 text-xl active:bg-zinc-100 disabled:opacity-30"
        >−</button>
        <span x-text="value" aria-live="polite" class="w-10 text-center text-2xl font-bold tabular-nums"></span>
        <button
            type="button"
            x-on:click="value = Math.min(999, value + 1)"
            @disabled($disabled)
            aria-label="{{ $label }}を1増やす"
            class="size-12 touch-manipulation rounded-md border border-zinc-400 text-xl active:bg-zinc-100 disabled:opacity-30"
        >＋</button>
    </div>
</div>

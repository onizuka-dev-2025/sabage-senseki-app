@props(['half', 'model', 'disabled' => false])

<fieldset @disabled($disabled) class="disabled:opacity-40">
    <legend class="mb-1.5 text-sm text-zinc-600"><span class="sr-only">{{ $half }}の</span>勝敗</legend>

    <div class="grid grid-cols-4 gap-1.5">
        @foreach (App\Enums\GameResult::cases() as $result)
            <label class="cursor-pointer rounded-md border border-zinc-400 py-2.5 text-center text-sm has-checked:border-accent has-checked:bg-accent has-checked:font-bold has-checked:text-white has-focus-visible:ring-2 has-focus-visible:ring-accent has-focus-visible:ring-offset-2">
                <input type="radio" wire:model="{{ $model }}" name="{{ $model }}" value="{{ $result->value }}" class="sr-only">
                {{ $result->label() }}
            </label>
        @endforeach
    </div>
</fieldset>

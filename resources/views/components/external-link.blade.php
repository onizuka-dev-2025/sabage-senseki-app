@props(['href'])

<a href="{{ $href }}" target="_blank" rel="noopener noreferrer" {{ $attributes->class('inline-flex items-center gap-1 text-sm underline') }}>
    {{ $slot }}<flux:icon name="arrow-top-right-on-square" class="size-3.5" /><span class="sr-only">（新しいタブで開く）</span>
</a>

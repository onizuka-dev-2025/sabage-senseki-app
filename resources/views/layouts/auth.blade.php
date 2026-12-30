@props(['title' => null, 'heading' => null, 'back' => false])

<!DOCTYPE html>
<html lang="ja">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased">
        <header class="relative flex h-14 items-center justify-center border-b border-zinc-200">
            @if ($back)
                <a href="{{ route('login') }}" wire:navigate class="absolute left-4 flex items-center gap-1 text-sm">
                    <flux:icon name="chevron-left" class="size-4" />戻る
                </a>
            @endif
            <p class="px-18 text-center leading-tight font-bold text-balance">{{ $heading ?? $title ?? config('app.name') }}</p>
        </header>

        <main class="mx-auto max-w-sm px-5 py-8">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>

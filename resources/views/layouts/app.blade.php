@props(['title' => null, 'back' => null])

@php
    $tabs = [
        ['route' => 'home', 'label' => 'ホーム', 'icon' => 'home'],
        ['route' => 'record', 'label' => '記録', 'icon' => 'pencil-square'],
        ['route' => 'statistics', 'active' => ['statistics', 'battle-days.*'], 'label' => '統計', 'icon' => 'chart-bar'],
        ['route' => 'fields', 'active' => ['fields', 'fields.*'], 'label' => 'フィールド', 'icon' => 'map-pin'],
        ['route' => 'settings', 'active' => ['settings', 'settings.*', 'terms'], 'label' => '設定', 'icon' => 'cog-6-tooth'],
    ];
@endphp

<!DOCTYPE html>
<html lang="ja">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased">
        {{-- PC：上部のナビゲーション --}}
        <header class="hidden border-b border-zinc-200 md:block">
            <div class="mx-auto flex h-14 max-w-5xl items-center justify-between px-6">
                <a href="{{ route('home') }}" wire:navigate class="font-bold">{{ config('app.name') }}</a>

                <nav aria-label="メインメニュー" class="flex gap-7 text-sm">
                    @foreach ($tabs as $tab)
                        <a
                            href="{{ route($tab['route']) }}"
                            wire:navigate
                            @if (request()->routeIs($tab['active'] ?? $tab['route'])) aria-current="page" @endif
                            class="text-zinc-500 hover:text-zinc-900 aria-[current=page]:font-bold aria-[current=page]:text-accent"
                        >{{ $tab['label'] }}</a>
                    @endforeach
                </nav>
            </div>
        </header>

        {{-- スマホ：画面名 --}}
        <header class="sticky top-0 z-10 flex h-14 items-center justify-center border-b border-zinc-200 bg-white md:hidden">
            @if ($back)
                <a href="{{ route($back) }}" wire:navigate class="absolute left-3 flex items-center gap-1 p-2 text-sm">
                    <flux:icon name="chevron-left" class="size-4" />戻る
                </a>
            @endif
            <p class="px-18 text-center leading-tight font-bold text-balance">{{ $title ?? config('app.name') }}</p>
        </header>

        <main class="mx-auto max-w-2xl px-4 pt-5 pb-28 md:py-10">
            @if ($back)
                <a href="{{ route($back) }}" wire:navigate class="mb-4 inline-flex items-center gap-1 text-sm max-md:hidden">
                    <flux:icon name="chevron-left" class="size-4" />戻る
                </a>
            @endif

            @can('write')
            @else
                <p class="mb-5 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    ゲストログイン中です。見本の戦績を見るだけで、記録の追加や変更はできません。
                </p>
            @endcan

            {{ $slot }}
        </main>

        {{-- スマホ：画面下のタブ --}}
        <nav aria-label="メインメニュー" class="fixed inset-x-0 bottom-0 z-10 grid grid-cols-5 border-t border-zinc-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
            @foreach ($tabs as $tab)
                <a
                    href="{{ route($tab['route']) }}"
                    wire:navigate
                    @if (request()->routeIs($tab['active'] ?? $tab['route'])) aria-current="page" @endif
                    class="flex flex-col items-center gap-1 py-2.5 text-[11px] text-zinc-500 aria-[current=page]:font-bold aria-[current=page]:text-accent"
                >
                    <flux:icon :name="$tab['icon']" class="size-6" />
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>

        @persist('toast')
            <flux:toast position="top end" />
        @endpersist

        @fluxScripts
    </body>
</html>

<x-layouts::app title="設定">
    <h1 class="mb-6 text-xl font-bold max-md:sr-only">設定</h1>

    <div class="flex items-center gap-4 rounded-xl border border-zinc-300 bg-zinc-50 px-5 py-4">
        <flux:icon name="user-circle" class="size-12 text-zinc-400" />
        <div class="min-w-0">
            <p class="font-bold break-words">{{ auth()->user()->nickname }}</p>
            @can('write')
                <p class="text-sm break-all text-zinc-500">{{ auth()->user()->email }}</p>
            @endcan
        </div>
    </div>

    @foreach ([
        'アカウント設定' => ['settings.account' => 'アカウント情報の変更', 'settings.password' => 'パスワードの変更'],
        '情報・その他' => ['terms' => '利用規約・プライバシーポリシー', 'settings.contact' => 'お問い合わせ'],
    ] as $heading => $links)
        {{-- ゲストが使えない項目は出さない --}}
        @php($links = auth()->user()->can('write') ? $links : Arr::only($links, 'terms'))
        @if ($links)
            <section class="mt-7">
                <h2 class="mb-1 text-sm font-bold text-zinc-600">{{ $heading }}</h2>
                <ul class="divide-y divide-zinc-300">
                    @foreach ($links as $route => $label)
                        <li>
                            <a href="{{ route($route) }}" wire:navigate class="flex items-center justify-between px-3 py-3.5 text-sm font-bold hover:bg-zinc-50">
                                {{ $label }}<flux:icon name="chevron-right" class="size-4 text-zinc-400" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach

    <form method="POST" action="{{ route('logout') }}" class="mt-8">
        @csrf
        <flux:button type="submit" class="h-12! w-full">ログアウト</flux:button>
    </form>
</x-layouts::app>

<x-layouts::app title="設定">
    <h1 class="mb-6 text-xl font-bold max-md:sr-only">設定</h1>

    <div class="rounded-xl border border-zinc-300 bg-zinc-50 px-5 py-4">
        <p class="font-bold">{{ auth()->user()->nickname }}</p>
        @can('write')
            <p class="text-sm text-zinc-500">{{ auth()->user()->email }}</p>
        @endcan
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-8">
        @csrf
        <flux:button type="submit" class="h-12! w-full">ログアウト</flux:button>
    </form>
</x-layouts::app>

<?php

use App\Enums\Region;
use App\Models\Field;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('フィールド一覧')] class extends Component {
    #[Url(as: 'q')]
    public string $search = '';

    /** 空のときは全国 */
    #[Url]
    public string $region = '';

    /**
     * @return Collection<int, Field>
     */
    #[Computed]
    public function fields(): Collection
    {
        $search = trim($this->search);

        return Field::query()
            ->where('is_published', true)
            ->when(Region::tryFrom($this->region), fn ($query, Region $region) => $query->whereIn('prefecture', $region->prefectures()))
            // 「%」や「_」も、ふつうの文字として探す
            ->when($search !== '', fn ($query) => $query->whereLike('name', '%'.addcslashes($search, '\\%_').'%'))
            ->orderBy('name')
            ->get();
    }
}; ?>

<div>
    <h1 class="mb-4 text-xl font-bold max-md:sr-only">フィールド一覧</h1>

    <flux:input wire:model.live.debounce.300ms="search" type="search" icon="magnifying-glass" placeholder="フィールド名を入力" aria-label="フィールド名で検索" />

    <div role="group" aria-label="地域" class="-mx-4 mt-3 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0">
        @foreach (['' => '全国'] + array_column(array_map(fn ($region) => [$region->value, $region->label()], App\Enums\Region::cases()), 1, 0) as $value => $label)
            <button
                type="button"
                wire:click="$set('region', '{{ $value }}')"
                aria-pressed="{{ $region === $value ? 'true' : 'false' }}"
                class="shrink-0 cursor-pointer rounded-full border border-zinc-400 px-4 py-1.5 text-sm aria-pressed:border-accent aria-pressed:bg-accent aria-pressed:font-bold aria-pressed:text-white"
            >{{ $label }}</button>
        @endforeach
    </div>

    <ul class="mt-4 space-y-3">
        @forelse ($this->fields as $field)
            <li wire:key="field-{{ $field->id }}">
                <a href="{{ route('fields.show', $field) }}" wire:navigate class="flex items-center justify-between gap-3 rounded-xl border border-zinc-300 px-4 py-3 hover:bg-zinc-50">
                    <span class="min-w-0">
                        <span class="block font-bold">{{ $field->name }}</span>
                        <span class="mt-0.5 block text-xs text-zinc-500">{{ $field->address }}</span>
                        <span class="mt-1.5 inline-block rounded bg-zinc-100 px-2 py-0.5 text-xs">{{ $field->indoor_outdoor->label() }}</span>
                    </span>
                    <flux:icon name="chevron-right" class="size-4 shrink-0 text-zinc-400" />
                </a>
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-zinc-300 px-4 py-10 text-center text-sm text-zinc-500">条件に合うフィールドがありません。</li>
        @endforelse
    </ul>
</div>

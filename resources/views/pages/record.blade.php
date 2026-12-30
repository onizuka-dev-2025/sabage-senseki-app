<?php

use App\Enums\GameResult;
use App\Models\BattleDay;
use App\Models\Field;
use App\Models\Game;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('戦績を記録する')] class extends Component {
    private const EMPTY_GAME = [
        'first_half_kills' => 0,
        'first_half_deaths' => 0,
        'first_half_result' => 'unknown',
        'second_half_kills' => 0,
        'second_half_deaths' => 0,
        'second_half_result' => 'unknown',
    ];

    #[Url(as: 'date')]
    public string $playedOn = '';

    #[Url(as: 'field')]
    public string $fieldId = '';

    /** @var array<string, int|string> 入力中のゲーム */
    public array $game = self::EMPTY_GAME;

    public string $comment = '';

    /** 編集中のゲーム。null のときは新しいゲームの追加 */
    #[Locked]
    public ?int $editingGameId = null;

    public function mount(): void
    {
        // ゲストには、見本の記録が入っている日を最初から見せる
        if ($this->playedOn === '' && $this->fieldId === '' && Auth::user()->isGuest()) {
            $latest = Auth::user()->battleDays()->latest('played_on')->first();
            $this->playedOn = $latest?->played_on->format('Y-m-d') ?? '';
            $this->fieldId = (string) $latest?->field_id;
        }

        if ($this->playedOn === '') {
            $this->playedOn = today()->format('Y-m-d');
        }

        $this->comment = $this->battleDay->comment ?? '';
    }

    /**
     * 選べるフィールド。非公開のフィールドは出さないが、
     * この日にすでに記録がある場合だけは、その記録を直せるように残す。
     *
     * @return Collection<int, Field>
     */
    #[Computed]
    public function fields(): Collection
    {
        return Field::query()
            ->where('is_published', true)
            ->when($this->battleDay, fn ($query, BattleDay $day) => $query->orWhere('id', $day->field_id))
            ->orderBy('name')
            ->get();
    }

    /**
     * 選んだ日付とフィールドの、自分の記録（まだ無ければ null）。
     */
    #[Computed]
    public function battleDay(): ?BattleDay
    {
        if (! ctype_digit($this->fieldId) || ! $this->hasValidDate()) {
            return null;
        }

        return Auth::user()->battleDays()
            ->with('games')
            ->where('field_id', (int) $this->fieldId)
            ->where('played_on', $this->playedOn)
            ->first();
    }

    public function updated(string $property): void
    {
        // 日付かフィールドを変えたら、その日の記録に切り替える
        if (in_array($property, ['playedOn', 'fieldId'], true)) {
            unset($this->battleDay, $this->fields);
            $this->resetValidation();
            $this->cancelEdit();
            $this->comment = $this->battleDay->comment ?? '';
        }
    }

    public function saveGame(): void
    {
        $this->authorize('write');

        $rules = $this->dayRules();

        foreach (['first_half', 'second_half'] as $half) {
            $rules["game.{$half}_kills"] = ['required', 'integer', 'min:0', 'max:999'];
            $rules["game.{$half}_deaths"] = ['required', 'integer', 'min:0', 'max:999'];
            $rules["game.{$half}_result"] = ['required', Rule::enum(GameResult::class)];
        }

        $values = $this->validate($rules)['game'];

        if ($this->editingGameId !== null) {
            $this->findGame($this->editingGameId)->update($values);
            $message = 'ゲームを直しました。';
        } else {
            $this->findOrCreateDay()->games()->create($values);
            $message = 'ゲームを保存しました。';
        }

        unset($this->battleDay, $this->fields);
        $this->cancelEdit();
        Flux::toast(variant: 'success', text: $message);
    }

    public function editGame(int $gameId): void
    {
        $this->authorize('write');

        $game = $this->findGame($gameId);
        $this->resetValidation();
        $this->editingGameId = $game->id;
        $this->game = [
            'first_half_kills' => $game->first_half_kills,
            'first_half_deaths' => $game->first_half_deaths,
            'first_half_result' => $game->first_half_result->value,
            'second_half_kills' => $game->second_half_kills,
            'second_half_deaths' => $game->second_half_deaths,
            'second_half_result' => $game->second_half_result->value,
        ];

        $this->js("document.getElementById('game-form').scrollIntoView({ behavior: 'smooth' })");
    }

    public function cancelEdit(): void
    {
        $this->reset('game', 'editingGameId');
    }

    public function deleteGame(int $gameId): void
    {
        $this->authorize('write');

        $this->findGame($gameId)->delete();

        if ($this->editingGameId === $gameId) {
            $this->cancelEdit();
        }

        $this->deleteDayIfEmpty();
        Flux::toast(variant: 'success', text: 'ゲームを削除しました。');
    }

    public function saveComment(): void
    {
        $this->authorize('write');

        $this->validate([...$this->dayRules(), 'comment' => ['string', 'max:2000']]);

        $comment = trim($this->comment);

        // 記録が無い日に空のコメントを保存しても、空の記録は作らない
        if ($comment !== '' || $this->battleDay) {
            $this->findOrCreateDay()->update(['comment' => $comment === '' ? null : $comment]);
        }

        $this->deleteDayIfEmpty();
        Flux::toast(variant: 'success', text: 'コメントを保存しました。');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function dayRules(): array
    {
        return [
            'playedOn' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'fieldId' => ['required', Rule::in($this->fields->modelKeys())],
        ];
    }

    private function hasValidDate(): bool
    {
        return validator(['date' => $this->playedOn], ['date' => 'required|date_format:Y-m-d'])->passes();
    }

    private function findOrCreateDay(): BattleDay
    {
        return Auth::user()->battleDays()->firstOrCreate([
            'played_on' => $this->playedOn,
            'field_id' => (int) $this->fieldId,
        ]);
    }

    /**
     * 自分のゲームだけを探す。ほかの人のゲームの番号が送られてきたら 404 になる。
     */
    private function findGame(int $gameId): Game
    {
        return Game::query()
            ->whereHas('battleDay', fn ($query) => $query->whereBelongsTo(Auth::user()))
            ->findOrFail($gameId);
    }

    /**
     * ゲームもコメントも無くなった日の記録は残さない。
     */
    private function deleteDayIfEmpty(): void
    {
        unset($this->battleDay, $this->fields);

        if ($this->battleDay && $this->battleDay->games->isEmpty() && $this->battleDay->comment === null) {
            $this->battleDay->delete();
            unset($this->battleDay, $this->fields);
        }
    }
}; ?>

@php
    $readOnly = auth()->user()->cannot('write');
    $games = $this->battleDay?->games ?? collect();
    $dayLabel = $playedOn === today()->format('Y-m-d') ? '今日' : 'この日';
    $editingNumber = $editingGameId ? $games->search(fn ($game) => $game->id === $editingGameId) + 1 : null;
@endphp

<div>
    <h1 class="mb-6 text-xl font-bold max-md:sr-only">戦績を記録する</h1>

    <div class="space-y-5">
        <flux:input wire:model.live="playedOn" type="date" label="日付" max="{{ today()->format('Y-m-d') }}" />

        <flux:select wire:model.live="fieldId" label="フィールド">
            <flux:select.option value="">フィールドを選ぶ</flux:select.option>
            @foreach ($this->fields as $field)
                <flux:select.option value="{{ $field->id }}">{{ $field->name }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <form wire:submit="saveGame" id="game-form" class="mt-7 scroll-mt-20">
        <h2 class="mb-3 font-bold">{{ $editingNumber ? $editingNumber.'ゲーム目を編集' : 'ゲームを追加' }}</h2>

        <div class="grid gap-4 md:grid-cols-2">
            @foreach (['first_half' => '前半戦', 'second_half' => '後半戦'] as $key => $half)
                <section class="grid content-start gap-3 rounded-lg border border-zinc-300 p-4">
                    <h3 class="font-bold">{{ $half }}</h3>
                    <x-counter label="キル" :$half model="game.{{ $key }}_kills" :disabled="$readOnly" />
                    <x-counter label="デス" :$half model="game.{{ $key }}_deaths" :disabled="$readOnly" />
                    <x-result-picker :$half model="game.{{ $key }}_result" :disabled="$readOnly" />
                    <flux:error name="game.{{ $key }}_kills" />
                    <flux:error name="game.{{ $key }}_deaths" />
                    <flux:error name="game.{{ $key }}_result" />
                </section>
            @endforeach
        </div>

        <flux:button type="submit" variant="primary" class="mt-4 h-12! w-full" :disabled="$readOnly">
            {{ $editingGameId ? '直した内容を保存' : 'ゲームを保存' }}
        </flux:button>

        @if ($editingGameId)
            <flux:button wire:click="cancelEdit" class="mt-2 h-12! w-full">編集をやめる</flux:button>
        @endif
    </form>

    <section class="mt-7">
        <h2 class="mb-2 text-sm font-bold text-zinc-600">{{ $dayLabel }}のゲーム（{{ $games->count() }}ゲーム）</h2>

        <ol class="space-y-2">
            @forelse ($games as $savedGame)
                <li wire:key="game-{{ $savedGame->id }}" class="rounded-lg bg-zinc-100 px-4 py-2.5 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <p>
                            <span class="font-bold">{{ $loop->iteration }}ゲーム目</span>
                            <span class="ml-2 tabular-nums">{{ $savedGame->kills() }}K / {{ $savedGame->deaths() }}D</span>
                        </p>
                        @unless ($readOnly)
                            <p class="flex gap-1">
                                <button type="button" wire:click="editGame({{ $savedGame->id }})" aria-label="{{ $loop->iteration }}ゲーム目を編集" class="cursor-pointer px-2 py-1.5">編集</button>
                                <button type="button" wire:click="deleteGame({{ $savedGame->id }})" wire:confirm="{{ $loop->iteration }}ゲーム目を削除しますか？" aria-label="{{ $loop->iteration }}ゲーム目を削除" class="cursor-pointer px-2 py-1.5 text-red-600">削除</button>
                            </p>
                        @endunless
                    </div>
                    <p class="text-zinc-600">{{ $savedGame->resultLabel() }}</p>
                </li>
            @empty
                <li class="rounded-lg border border-dashed border-zinc-300 px-4 py-5 text-center text-sm text-zinc-500">まだゲームがありません。</li>
            @endforelse
        </ol>
    </section>

    <form wire:submit="saveComment" class="mt-7">
        <flux:textarea wire:model="comment" label="{{ $dayLabel }}のコメント" placeholder="{{ $dayLabel }}の反省・気づきを入力" rows="3" maxlength="2000" :disabled="$readOnly" />
        <flux:button type="submit" class="mt-3 h-12! w-full" :disabled="$readOnly">コメントを保存</flux:button>
    </form>
</div>

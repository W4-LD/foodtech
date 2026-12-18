<div>
    {{-- Progress --}}
    @unless ($edit)
        <ol class="mb-8 flex items-center gap-2 text-xs font-semibold text-stone-500 sm:text-sm">
            @foreach (['setup' => 'Plates', 'pick' => 'Choose a base', 'edit' => 'Adjust grams'] as $k => $l)
                @php($done = array_search($step, ['setup', 'pick', 'edit']) > array_search($k, ['setup', 'pick', 'edit']))
                <li class="flex items-center gap-2">
                    <span @class(['grid size-6 place-items-center rounded-full', 'bg-brand-700 text-white' => $step === $k, 'bg-citrus text-ink' => $done, 'bg-stone-200' => ! $done && $step !== $k])>{{ $done ? '✓' : $loop->iteration }}</span>
                    <span @class(['text-ink' => $step === $k])>{{ $l }}</span>
                    @unless ($loop->last)<span class="mx-1 h-px w-6 bg-stone-300 sm:w-12"></span>@endunless
                </li>
            @endforeach
            <li class="ml-auto flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full bg-stone-200">4</span> Checkout</li>
        </ol>
    @endunless

    @if ($step === 'setup')
        <div class="mx-auto max-w-2xl">
            <h1 class="text-3xl font-bold">How many plates?</h1>
            <p class="mt-2 text-stone-600">Order the same plate several times, or customize each one separately.</p>
            <div class="card mt-6 p-6">
                <label class="label">Number of plates</label>
                <div class="flex items-center gap-3">
                    <button type="button" wire:click="$set('count', {{ max(1, $count - 1) }})" class="grid size-11 place-items-center rounded-full bg-stone-100 text-xl font-bold">−</button>
                    <input type="number" min="1" max="30" wire:model.live="count" class="input w-24 text-center text-lg font-bold">
                    <button type="button" wire:click="$set('count', {{ min(30, $count + 1) }})" class="grid size-11 place-items-center rounded-full bg-stone-100 text-xl font-bold">+</button>
                </div>
                @error('count')<p class="error">{{ $message }}</p>@enderror

                @if ($count > 1)
                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        <label @class(['cursor-pointer rounded-2xl p-4 ring-2 transition', 'ring-brand-600 bg-brand-50' => $mode === 'same', 'ring-stone-200' => $mode !== 'same'])>
                            <input type="radio" wire:model.live="mode" value="same" class="sr-only">
                            <p class="font-semibold">{{ $count }} identical plates</p>
                            <p class="mt-1 text-sm text-stone-600">Build one plate; we prepare it {{ $count }} times.</p>
                        </label>
                        <label @class(['cursor-pointer rounded-2xl p-4 ring-2 transition', 'ring-brand-600 bg-brand-50' => $mode === 'different', 'ring-stone-200' => $mode !== 'different'])>
                            <input type="radio" wire:model.live="mode" value="different" class="sr-only">
                            <p class="font-semibold">Each plate different</p>
                            <p class="mt-1 text-sm text-stone-600">Customize plate 1, plate 2… one after another.</p>
                        </label>
                    </div>
                @endif
                <button wire:click="startBuilding" class="btn-primary mt-6 w-full">Continue</button>
            </div>
        </div>
    @elseif ($step === 'pick')
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                @if ($mode === 'different')<p class="eyebrow">Plate {{ $current }} of {{ $count }}</p>@endif
                <h1 class="mt-1 text-3xl font-bold">Choose a starting point</h1>
                <p class="mt-1 text-stone-600">Pick a menu meal and adjust it, or start from an empty plate.</p>
            </div>
            <button wire:click="back" class="btn-ghost">← Back</button>
        </div>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <button wire:click="startFromScratch" class="card flex flex-col items-center justify-center border-2 border-dashed border-stone-300 p-8 text-center ring-0 hover:bg-white">
                <span class="grid size-12 place-items-center rounded-full bg-citrus text-2xl">+</span>
                <span class="mt-3 font-semibold">Build from scratch</span>
                <span class="mt-1 text-sm text-stone-500">Choose every ingredient and gram yourself.</span>
            </button>
            @foreach ($this->savedMeals as $s)
                <button wire:key="saved-{{ $s->id }}" wire:click="useSaved({{ $s->id }})" class="card p-5 text-left hover:shadow-lg">
                    <span class="badge bg-brand-100 text-brand-800">Saved</span>
                    <p class="mt-2 font-semibold">{{ $s->name }}</p>
                    <p class="text-sm text-stone-500">{{ count($s->ingredients) }} ingredients</p>
                </button>
            @endforeach
            @foreach ($this->meals as $m)
                @php($t = $m->totals())
                <button wire:key="pick-{{ $m->id }}" wire:click="chooseMeal({{ $m->id }})" @disabled(! $m->isAvailable()) class="card flex gap-4 p-5 text-left transition hover:shadow-lg disabled:opacity-50">
                    <x-food-thumb :src="$m->imageUrl()" :name="$m->name" />
                    <span class="min-w-0">
                        <span class="block font-semibold leading-snug">{{ $m->name }}</span>
                        <span class="block text-sm font-bold">{{ money($t->priceCents) }}</span>
                        <x-macros :t="$t" size="sm" class="mt-2" />
                    </span>
                </button>
            @endforeach
        </div>
    @else
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                @if ($edit)<p class="eyebrow">Editing a plate in your order</p>@elseif ($mode === 'different')<p class="eyebrow">Plate {{ $current }} of {{ $count }}</p>@elseif ($count > 1)<p class="eyebrow">{{ $count }} identical plates</p>@endif
                <input wire:model.blur="name" class="mt-1 w-full border-0 bg-transparent p-0 text-3xl font-bold focus:ring-0" aria-label="Plate name">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-2">
                @if ($mealId)<button wire:click="resetToMeal" class="btn-ghost btn-sm">Reset to recipe</button>@endif
                <button wire:click="back" class="btn-ghost btn-sm">← Back</button>
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
            <div>
                @include('partials.plate-editor')
                <div class="mt-4">
                    <label class="label" for="notes">Note for the kitchen (optional)</label>
                    <textarea id="notes" wire:model.blur="notes" rows="2" maxlength="300" class="input" placeholder="e.g. sauce on the side"></textarea>
                </div>
            </div>
            <div class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                @include('partials.plate-totals', ['t' => $this->plate['totals'], 'error' => $this->plate['error'], 'qty' => $mode === 'same' || $edit ? $count : 1, 'adjustment' => $this->plateAdjustmentCents()])
                <button wire:click="savePlate" wire:loading.attr="disabled" class="btn-primary w-full py-3 text-base" @disabled($this->plate['error'])>
                    @if ($edit) Save changes
                    @elseif ($mode === 'different' && $current < $count) Save plate {{ $current }} & continue
                    @else Add to my order
                    @endif
                </button>
                @if (auth()->user()?->hasRole('customer'))
                    <button wire:click="saveToFavourites" class="btn-ghost w-full">♡ Save to my meals</button>
                @endif
                @if ($mode === 'different' && count($built))
                    <div class="card p-4 text-sm">
                        <p class="font-semibold">Plates ready</p>
                        <ul class="mt-2 space-y-1 text-stone-600">@foreach ($built as $i => $b)<li>{{ $i + 1 }}. {{ $b['name'] }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
